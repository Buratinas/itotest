<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Event;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class EventImportService
{
    public const RESULT_IMPORTED = 'imported';
    public const RESULT_UPDATED = 'updated';
    public const RESULT_SKIPPED = 'skipped';
    public const RESULT_FAILED = 'failed';

    /**
     * CSV header contract for imports.
     *
     * The importer lowercases and trims incoming headers before comparison,
     * so `Name`, ` name `, and `NAME` are all normalized to `name`.
     *
     * @var list<string>
     */
    public const REQUIRED_HEADERS = ['name', 'date', 'location', 'capacity'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @return array{
     *     imported: int,
     *     updated: int,
     *     skipped: int,
     *     failed: int,
     *     total_rows: int,
     *     errors: list<array{row: int, message: string}>
     * }
     */
    public function importFromCsv(string $path): array
    {
        $file = new \SplFileObject($path, 'r');
        $file->setCsvControl(',', '"', '');
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);

        $header = $file->fgetcsv();

        if (false === $header || [null] === $header) {
            return $this->createFailureResult('CSV header row is missing.');
        }

        $normalizedHeader = $this->normalizeHeaders($header);
        if (! $this->hasRequiredHeaders($normalizedHeader)) {
            return $this->createFailureResult(sprintf(
                'CSV headers must include exactly: %s (case-insensitive; surrounding spaces ignored).',
                implode(',', self::REQUIRED_HEADERS),
            ));
        }

        $counts = [
            self::RESULT_IMPORTED => 0,
            self::RESULT_UPDATED => 0,
            self::RESULT_SKIPPED => 0,
            self::RESULT_FAILED => 0,
            'total_rows' => 0,
        ];
        $errors = [];

        foreach ($file as $index => $row) {
            if (0 === $index || ! is_array($row) || [null] === $row) {
                continue;
            }

            $rowNumber = $index + 1;
            $counts['total_rows']++;

            try {
                $result = $this->processRow($normalizedHeader, $row, $rowNumber, $errors);

                if (! array_key_exists($result, $counts)) {
                    $counts[self::RESULT_FAILED]++;
                    $errors[] = ['row' => $rowNumber, 'message' => 'Unexpected row processing result.'];
                    continue;
                }

                $counts[$result]++;

            } catch (\Throwable $exception) {
                $counts[self::RESULT_FAILED]++;
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => sprintf('Unhandled error: %s', $exception->getMessage()),
                ];
            }
        }

        return [
            self::RESULT_IMPORTED => $counts[self::RESULT_IMPORTED],
            self::RESULT_UPDATED => $counts[self::RESULT_UPDATED],
            self::RESULT_SKIPPED => $counts[self::RESULT_SKIPPED],
            self::RESULT_FAILED => $counts[self::RESULT_FAILED],
            'total_rows' => $counts['total_rows'],
            'errors' => $errors,
        ];
    }

    /**
     * @param list<string> $headers
     * @param list<string|null> $row
     * @param list<array{row: int, message: string}> $errors
     */
    private function processRow(array $headers, array $row, int $rowNumber, array &$errors): string
    {
        $payload = $this->buildPayload($headers, $row);

        if ($this->isBlankRow($payload) || $this->isCommentRow($payload)) {
            return self::RESULT_SKIPPED;
        }

        foreach (self::REQUIRED_HEADERS as $requiredHeader) {
            if (! isset($payload[$requiredHeader]) || '' === $payload[$requiredHeader]) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => sprintf('Missing required field "%s".', $requiredHeader),
                ];

                return self::RESULT_FAILED;
            }
        }

        $eventDate = $this->parseDate((string) $payload['date']);
        if (! $eventDate instanceof \DateTimeImmutable) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => 'Invalid date format. Accepted formats: DATE_ATOM, Y-m-d H:i:s, Y-m-d.',
            ];

            return self::RESULT_FAILED;
        }

        $capacity = $this->parseCapacity((string) $payload['capacity']);
        if (null === $capacity) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => 'Capacity must be an integer greater than 0.',
            ];

            return self::RESULT_FAILED;
        }

        $name = (string) $payload['name'];
        $location = (string) $payload['location'];

        $event = $this->eventRepository()->findOneByNameDateLocation($name, $eventDate, $location);

        if (! $event instanceof Event) {
            $event = new Event();
            $this->entityManager->persist($event);
            $result = self::RESULT_IMPORTED;
        } else {
            $result = self::RESULT_UPDATED;
        }

        $this->applyNormalizedData($event, $name, $eventDate, $location, $capacity);

        $violations = $this->validator->validate($event);
        if (count($violations) > 0) {
            $reasons = [];
            foreach ($violations as $violation) {
                $reasons[] = sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
            }

            $errors[] = [
                'row' => $rowNumber,
                'message' => sprintf('Entity validation failed (%s).', implode('; ', $reasons)),
            ];

            if (self::RESULT_IMPORTED === $result) {
                $this->entityManager->detach($event);
            }

            return self::RESULT_FAILED;
        }

        try {
            if (self::RESULT_IMPORTED === $result || self::RESULT_UPDATED === $result) {
                $this->entityManager->flush();
            }

            return $result;
        } catch (UniqueConstraintViolationException) {
            if (self::RESULT_IMPORTED === $result) {
                $this->entityManager->detach($event);
            }

            $existingEvent = $this->eventRepository()->findOneByNameDateLocation($name, $eventDate, $location);
            if (! $existingEvent instanceof Event) {
                throw new \RuntimeException('Unique constraint violation occurred, but event could not be re-fetched.');
            }

            $this->applyNormalizedData($existingEvent, $name, $eventDate, $location, $capacity);

            $this->entityManager->flush();

            return self::RESULT_UPDATED;
        }
    }

    /** @param array<string, string|null> $payload */
    private function isBlankRow(array $payload): bool
    {
        foreach ($payload as $value) {
            if (null !== $value && '' !== $value) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, string|null> $payload */
    private function isCommentRow(array $payload): bool
    {
        $first = $payload[self::REQUIRED_HEADERS[0]] ?? null;

        return is_string($first) && str_starts_with($first, '#');
    }


    private function eventRepository()
    {
        return $this->entityManager->getRepository(Event::class);
    }

    private function applyNormalizedData(Event $event, string $name, \DateTimeImmutable $date, string $location, int $capacity): void
    {
        if ($event->getCapacity() !== $capacity) {
            $event->setCapacity($capacity);
        }

        if ($event->getName() !== $name) {
            $event->setName($name);
        }

        if ($event->getLocation() !== $location) {
            $event->setLocation($location);
        }

        if (! $event->getDate() instanceof \DateTimeImmutable || $event->getDate()->getTimestamp() !== $date->getTimestamp()) {
            $event->setDate($date);
        }
    }

    /**
     * @param list<string> $headers
     * @param list<string|null> $row
     *
     * @return array<string, string|null>
     */
    private function buildPayload(array $headers, array $row): array
    {
        $payload = [];

        foreach ($headers as $index => $header) {
            $value = $row[$index] ?? null;
            $payload[$header] = null === $value ? null : trim($value);
        }

        return $payload;
    }

    /** @param array<int, mixed> $header */
    private function normalizeHeaders(array $header): array
    {
        return array_values(array_map(
            static fn (mixed $column): string => strtolower(trim((string) $column)),
            $header,
        ));
    }

    /** @param list<string> $normalizedHeader */
    private function hasRequiredHeaders(array $normalizedHeader): bool
    {
        return [] === array_diff(self::REQUIRED_HEADERS, $normalizedHeader);
    }

    private function parseDate(string $date): ?\DateTimeImmutable
    {
        $utc = new \DateTimeZone('UTC');

        $atom = \DateTimeImmutable::createFromFormat(DATE_ATOM, $date);
        if ($this->isStrictlyParsedDate($atom, $date, DATE_ATOM)) {
            return $atom;
        }

        $dateTime = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date, $utc);
        if ($this->isStrictlyParsedDate($dateTime, $date, 'Y-m-d H:i:s')) {
            return $dateTime;
        }

        $dateOnly = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $utc);
        if ($this->isStrictlyParsedDate($dateOnly, $date, 'Y-m-d')) {
            return $dateOnly;
        }

        return null;
    }

    private function isStrictlyParsedDate(\DateTimeImmutable|false $dateTime, string $input, string $outputFormat): bool
    {
        $errors = \DateTimeImmutable::getLastErrors();

        if (! $dateTime instanceof \DateTimeImmutable) {
            return false;
        }

        if (false !== $errors && (0 !== $errors['warning_count'] || 0 !== $errors['error_count'])) {
            return false;
        }

        return $dateTime->format($outputFormat) === $input;
    }

    private function parseCapacity(string $capacity): ?int
    {
        if (! preg_match('/^-?\d+$/', $capacity)) {
            return null;
        }

        $value = (int) $capacity;

        return $value > 0 ? $value : null;
    }

    /**
     * @return array{imported: int, updated: int, skipped: int, failed: int, total_rows: int, errors: list<array{row: int, message: string}>}
     */
    private function createFailureResult(string $message): array
    {
        return [
            self::RESULT_IMPORTED => 0,
            self::RESULT_UPDATED => 0,
            self::RESULT_SKIPPED => 0,
            self::RESULT_FAILED => 1,
            'total_rows' => 0,
            'errors' => [
                ['row' => 1, 'message' => $message],
            ],
        ];
    }
}

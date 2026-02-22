<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Event;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EventImportService
{
    public const RESULT_IMPORTED = 'imported';
    public const RESULT_UPDATED = 'updated';
    public const RESULT_SKIPPED = 'skipped';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EventRepository $eventRepository,
    ) {
    }

    /**
     * @param list<string> $headers
     * @param list<string|null> $row
     */
    public function processRow(array $headers, array $row): string
    {
        $payload = $this->buildPayload($headers, $row);

        $name = $payload['name'] ?? null;
        $date = $payload['date'] ?? null;
        $location = $payload['location'] ?? null;
        $capacity = $payload['capacity'] ?? null;

        if (null === $name || '' === $name || null === $date || '' === $date || null === $location || '' === $location || null === $capacity || '' === $capacity) {
            return self::RESULT_SKIPPED;
        }

        if (! ctype_digit($capacity) || (int) $capacity <= 0) {
            return self::RESULT_SKIPPED;
        }

        try {
            $eventDate = new \DateTimeImmutable($date);
        } catch (\Exception) {
            return self::RESULT_SKIPPED;
        }

        $event = $this->eventRepository->findOneBy([
            'name' => $name,
            'date' => $eventDate,
        ]);

        if ($event instanceof Event) {
            $event
                ->setLocation($location)
                ->setCapacity((int) $capacity);

            $this->entityManager->flush();

            return self::RESULT_UPDATED;
        }

        $event = (new Event())
            ->setName($name)
            ->setDate($eventDate)
            ->setLocation($location)
            ->setCapacity((int) $capacity);

        $this->entityManager->persist($event);
        $this->entityManager->flush();

        return self::RESULT_IMPORTED;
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
}

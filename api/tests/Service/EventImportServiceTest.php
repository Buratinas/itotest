<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\EventImportService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Doctrine\ORM\EntityRepository;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class EventImportServiceTest extends TestCase
{
    public function testImportFailsWhenRequiredHeadersAreMissing(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $eventRepository = $this->createMock(EntityRepository::class);
        $eventRepository->expects(self::never())->method('findOneBy');
        $entityManager->expects(self::never())->method('getRepository');

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::never())->method('validate');

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(<<<CSV
name,date,location
SymfonyCon,2031-09-15 10:00:00,Paris
CSV
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(0, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(0, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(1, $result['failed']);
        self::assertSame(0, $result['total_rows']);
        self::assertStringContainsString('name,date,location,capacity', $result['errors'][0]['reason']);

        @unlink($path);
    }

    public function testImportCollectsRowLevelValidationErrorsWithoutFailingWholeImport(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $eventRepository = $this->createMock(EntityRepository::class);
        $eventRepository->expects(self::never())->method('findOneBy');
        $entityManager->expects(self::never())->method('getRepository');

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::never())->method('validate');

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(<<<CSV
name,date,location,capacity
InvalidDate,not-a-date,Paris,100
InvalidCapacity,2031-09-15 10:00:00,Paris,zero
MissingLocation,2031-09-15 10:00:00,,100
CSV
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(0, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(3, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(0, $result['failed']);
        self::assertSame(3, $result['total_rows']);
        self::assertCount(3, $result['errors']);
        self::assertStringContainsString('Invalid date format', $result['errors'][0]['reason']);
        self::assertStringContainsString('Capacity must be an integer greater than 0', $result['errors'][1]['reason']);
        self::assertStringContainsString('Missing required field "location"', $result['errors'][2]['reason']);

        @unlink($path);
    }

    public function testImportSkipsRowWhenEntityValidationFails(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('detach');
        $entityManager->expects(self::never())->method('flush');

        $eventRepository = $this->createMock(EntityRepository::class);
        $eventRepository->expects(self::once())->method('findOneBy')->willReturn(null);
        $entityManager->expects(self::once())->method('getRepository')->with(\App\Entity\Event::class)->willReturn($eventRepository);

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::once())->method('validate')->willReturn(new ConstraintViolationList([
            new ConstraintViolation('This value is too long.', '', [], null, 'name', 'Value'),
        ]));

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(<<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
CSV
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(0, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(1, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(0, $result['failed']);
        self::assertSame(1, $result['total_rows']);
        self::assertStringContainsString('Entity validation failed', $result['errors'][0]['reason']);

        @unlink($path);
    }

    public function testImportMarksRowAsFailedWhenUnexpectedExceptionOccurs(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $eventRepository = $this->createMock(EntityRepository::class);
        $eventRepository->expects(self::once())->method('findOneBy')->willThrowException(new \RuntimeException('boom'));
        $entityManager->expects(self::once())->method('getRepository')->with(\App\Entity\Event::class)->willReturn($eventRepository);

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::never())->method('validate');

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(<<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
CSV
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(0, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(0, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(1, $result['failed']);
        self::assertSame(1, $result['total_rows']);
        self::assertStringContainsString('Unhandled error: boom', $result['errors'][0]['reason']);

        @unlink($path);
    }

    private function createCsvFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'events-import-service-');
        if (false === $path) {
            throw new \RuntimeException('Unable to create temporary CSV file.');
        }

        $result = file_put_contents($path, $content);
        if (false === $result) {
            throw new \RuntimeException('Unable to write temporary CSV file.');
        }

        return $path;
    }
}

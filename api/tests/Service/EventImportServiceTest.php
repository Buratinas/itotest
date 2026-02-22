<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Event;
use App\Service\EventImportService;
use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class EventImportServiceTest extends TestCase
{
    public function testImportFailsWhenRequiredHeadersAreMissing(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $entityManager->expects(self::never())->method('getRepository');

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::never())->method('validate');

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(
            <<<CSV
name,date,location
SymfonyCon,2031-09-15 10:00:00,Paris
CSV,
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(0, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(0, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(1, $result[EventImportService::RESULT_FAILED]);
        self::assertSame(0, $result['total_rows']);
        self::assertStringContainsString('name,date,location,capacity', $result['errors'][0]['message']);

        @unlink($path);
    }

    public function testImportCollectsRowLevelValidationErrorsWithoutFailingWholeImport(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $entityManager->expects(self::never())->method('getRepository');

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::never())->method('validate');

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
InvalidDate,not-a-date,Paris,100
InvalidCapacity,2031-09-15 10:00:00,Paris,zero
MissingLocation,2031-09-15 10:00:00,,100
CSV,
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(0, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(0, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(3, $result[EventImportService::RESULT_FAILED]);
        self::assertSame(3, $result['total_rows']);
        self::assertCount(3, $result['errors']);

        @unlink($path);
    }


    public function testImportSkipsBlankAndCommentRows(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('flush');
        $entityManager->expects(self::once())->method('getRepository')->with(Event::class)->willReturn($this->createRepositoryStub(static fn(): ?Event => null));

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::once())->method('validate')->willReturn(new ConstraintViolationList());

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
# Comment,ignored,ignored,ignored
,, ,
SymfonyCon,2031-09-15 10:00:00,Paris,100
CSV,
        );

        $result = $service->importFromCsv($path);

        self::assertSame(1, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(0, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(2, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(0, $result[EventImportService::RESULT_FAILED]);

        @unlink($path);
    }

    public function testImportSkipsRowWhenEntityValidationFails(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('detach');
        $entityManager->expects(self::never())->method('flush');
        $entityManager->expects(self::once())->method('getRepository')->with(Event::class)->willReturn($this->createRepositoryStub(static fn(): ?Event => null));

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::once())->method('validate')->willReturn(new ConstraintViolationList([
            new ConstraintViolation('This value is too long.', '', [], null, 'name', 'Value'),
        ]));

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
CSV,
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(1, $result[EventImportService::RESULT_FAILED]);

        @unlink($path);
    }

    public function testImportRecoversFromUniqueConstraintViolationByRefetchingEvent(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('detach');
        $entityManager->expects(self::exactly(2))->method('flush')
            ->willReturnCallback(function (): void {
                static $callCount = 0;
                $callCount++;

                if (1 === $callCount) {
                    throw $this->createUniqueConstraintViolationException();
                }
            });

        $existingEvent = (new Event())
            ->setName('SymfonyCon')
            ->setDate(new \DateTimeImmutable('2031-09-15 10:00:00'))
            ->setLocation('Paris')
            ->setCapacity(100);

        $entityManager->expects(self::exactly(2))
            ->method('getRepository')
            ->with(Event::class)
            ->willReturn($this->createRepositoryStub(static function () use (&$existingEvent): ?Event {
                static $callCount = 0;
                $callCount++;

                return 1 === $callCount ? null : $existingEvent;
            }));

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validate')
            ->willReturn(new ConstraintViolationList());

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,150
CSV,
        );

        $result = $service->importFromCsv($path);

        self::assertSame(0, $result[EventImportService::RESULT_IMPORTED]);
        self::assertSame(1, $result[EventImportService::RESULT_UPDATED]);
        self::assertSame(0, $result[EventImportService::RESULT_SKIPPED]);
        self::assertSame(0, $result[EventImportService::RESULT_FAILED]);
        self::assertSame(150, $existingEvent->getCapacity());

        @unlink($path);
    }

    public function testImportMarksRowAsFailedWhenUnexpectedExceptionOccurs(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $entityManager->expects(self::once())->method('getRepository')->with(Event::class)->willReturn($this->createRepositoryStub(static function (): ?Event {
            throw new \RuntimeException('boom');
        }));

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::never())->method('validate');

        $service = new EventImportService($entityManager, $validator);

        $path = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
CSV,
        );

        $result = $service->importFromCsv($path);

        self::assertSame(1, $result[EventImportService::RESULT_FAILED]);
        self::assertStringContainsString('Unhandled error: boom', $result['errors'][0]['message']);

        @unlink($path);
    }

    private function createRepositoryStub(callable $finder): EntityRepository
    {
        return new class ($finder) extends EntityRepository {
            public function __construct(private $finder) {}

            public function findOneByNameDateLocation(string $name, \DateTimeImmutable $date, string $location): ?Event
            {
                return ($this->finder)($name, $date, $location);
            }
        };
    }

    private function createUniqueConstraintViolationException(): UniqueConstraintViolationException
    {
        $driverException = new class extends \RuntimeException implements DriverException {
            public function getSQLState(): ?string
            {
                return '23000';
            }
        };

        return new UniqueConstraintViolationException($driverException, null);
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

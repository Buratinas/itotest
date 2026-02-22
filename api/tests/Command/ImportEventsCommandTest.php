<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\ImportEventsCommand;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ImportEventsCommandTest extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($metadata);

        self::ensureKernelShutdown();
    }

    public function testUnreadableOrMissingFileReturnsFailureAndClearMessage(): void
    {
        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => '/tmp/this-file-does-not-exist.csv',
        ]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertMatchesRegularExpression('/does not exist or is not\s+readable/', $commandTester->getDisplay());
    }

    public function testMissingRequiredHeadersReturnsFailure(): void
    {
        $csvPath = $this->createCsvFile(
            <<<CSV
name,date,location
SymfonyCon,2031-09-15 10:00:00,Paris
CSV,
        );

        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => $csvPath,
        ]);

        self::assertSame(Command::FAILURE, $exitCode);

        $output = $commandTester->getDisplay();
        self::assertStringContainsString('CSV headers must include exactly: name,date,location,capacity', $output);
        self::assertStringContainsString('Failed: 1', $output);

        @unlink($csvPath);
    }

    public function testValidCsvCreatesNewEventsAndTracksImportedCount(): void
    {
        $csvPath = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
API Platform Live,2031-10-01 09:00:00,London,200
CSV,
        );

        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => $csvPath,
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);

        $output = $commandTester->getDisplay();
        self::assertStringContainsString('Imported: 2', $output);
        self::assertStringContainsString('Updated: 0', $output);
        self::assertStringContainsString('Failed: 0', $output);

        $eventRepository = $this->eventRepository();
        self::assertSame(2, $eventRepository->count([]));

        @unlink($csvPath);
    }

    public function testReImportSameNaturalKeyUpdatesExistingRowsWithoutDuplicates(): void
    {
        $initialCsvPath = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
CSV,
        );

        $updatedCsvPath = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,150
CSV,
        );

        $commandTester = $this->createCommandTester();

        self::assertSame(Command::SUCCESS, $commandTester->execute(['path' => $initialCsvPath]));
        self::assertSame(Command::SUCCESS, $commandTester->execute(['path' => $updatedCsvPath]));

        $output = $commandTester->getDisplay();
        self::assertStringContainsString('Imported: 0', $output);
        self::assertStringContainsString('Updated: 1', $output);
        self::assertStringContainsString('Failed: 0', $output);

        $eventRepository = $this->eventRepository();
        self::assertSame(1, $eventRepository->count([]));

        $event = $eventRepository->findOneBy(['name' => 'SymfonyCon']);
        self::assertNotNull($event);
        self::assertSame(150, $event->getCapacity());

        @unlink($initialCsvPath);
        @unlink($updatedCsvPath);
    }

    public function testMixedFileIncrementsFailedButContinuesProcessingValidRows(): void
    {
        $csvPath = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
Bad Date,not-a-date,Paris,100
API Platform Live,2031-10-01 09:00:00,London,200
CSV,
        );

        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => $csvPath,
        ]);

        self::assertSame(Command::FAILURE, $exitCode);

        $output = $commandTester->getDisplay();
        self::assertStringContainsString('Imported: 2', $output);
        self::assertStringContainsString('Failed: 1', $output);

        $eventRepository = $this->eventRepository();
        self::assertSame(2, $eventRepository->count([]));

        @unlink($csvPath);
    }

    public function testEmptyOrBlankRowsAreCountedAsSkipped(): void
    {
        $csvPath = $this->createCsvFile(
            <<<CSV
name,date,location,capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
,,,
, , ,
CSV,
        );

        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => $csvPath,
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);

        $output = $commandTester->getDisplay();
        self::assertStringContainsString('Imported: 1', $output);
        self::assertStringContainsString('Skipped: 2', $output);
        self::assertStringContainsString('Failed: 0', $output);

        @unlink($csvPath);
    }

    private function createCommandTester(): CommandTester
    {
        self::bootKernel();

        $application = new Application(self::$kernel);
        $application->add(self::getContainer()->get(ImportEventsCommand::class));

        $command = $application->find('app:import:events');

        return new CommandTester($command);
    }

    private function createCsvFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'events-import-');
        if (false === $path) {
            throw new \RuntimeException('Unable to create temporary CSV file.');
        }

        $result = file_put_contents($path, $content);
        if (false === $result) {
            throw new \RuntimeException('Unable to write temporary CSV file.');
        }

        return $path;
    }

    private function eventRepository(): EventRepository
    {
        self::bootKernel();

        return self::getContainer()->get(EventRepository::class);
    }
}

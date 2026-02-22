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

    public function testFailsWhenCsvFileDoesNotExist(): void
    {
        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => '/tmp/this-file-does-not-exist.csv',
        ]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString('does not exist or is not', $commandTester->getDisplay());
    }

    public function testImportsRowsAndPrintsSummaryCounts(): void
    {
        $csvPath = $this->createCsvFile(<<<CSV
 Name , DATE , Location , Capacity
SymfonyCon,2031-09-15 10:00:00,Paris,100
SymfonyCon,2031-09-15 10:00:00,Paris,150
# Comment row,ignored,ignored,ignored
, , ,
CSV
        );

        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => $csvPath,
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);

        $output = $commandTester->getDisplay();
        self::assertStringContainsString('Imported: 1', $output);
        self::assertStringContainsString('Updated: 1', $output);
        self::assertStringContainsString('Skipped: 2', $output);
        self::assertStringContainsString('Failed: 0', $output);

        self::bootKernel();
        $eventRepository = self::getContainer()->get(EventRepository::class);
        $event = $eventRepository->findOneBy(['name' => 'SymfonyCon']);

        self::assertNotNull($event);
        self::assertSame('Paris', $event->getLocation());
        self::assertSame(150, $event->getCapacity());

        self::ensureKernelShutdown();

        @unlink($csvPath);
    }


    public function testFailsWhenRowsHaveValidationErrorsAndPrintsFailureSummary(): void
    {
        $csvPath = $this->createCsvFile(<<<CSV
name,date,location,capacity
InvalidDate,not-a-date,Paris,100
InvalidCapacity,2031-09-15 10:00:00,Paris,zero
CSV
        );

        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'path' => $csvPath,
        ]);

        self::assertSame(Command::FAILURE, $exitCode);

        $output = $commandTester->getDisplay();
        self::assertStringContainsString('Imported: 0', $output);
        self::assertStringContainsString('Updated: 0', $output);
        self::assertStringContainsString('Skipped: 0', $output);
        self::assertStringContainsString('Failed: 2', $output);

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
}

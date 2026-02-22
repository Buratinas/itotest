<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\EventImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:import:events', description: 'Import events from CSV using natural key (name + date + location).')]
final class ImportEventsCommand extends Command
{
    public function __construct(private readonly EventImportService $eventImportService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('path', InputArgument::REQUIRED, 'Path to the CSV file. Natural key: name + date + location.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = (string) $input->getArgument('path');

        if (! is_file($path) || ! is_readable($path)) {
            $io->error(sprintf('CSV file "%s" does not exist or is not readable.', $path));

            return Command::FAILURE;
        }

        $result = $this->eventImportService->importFromCsv($path);

        $maxFailureDetails = 5;
        $failureDetails = array_slice($result['errors'], 0, $maxFailureDetails);

        foreach ($failureDetails as $error) {
            $io->warning(sprintf('Row %d: %s', $error['row'], $error['message']));
        }

        if (count($result['errors']) > $maxFailureDetails) {
            $io->note(sprintf(
                'Showing first %d failures of %d total. Check application logs for full details.',
                $maxFailureDetails,
                count($result['errors']),
            ));
        }

        $io->writeln(sprintf('Imported: %d', $result[EventImportService::RESULT_IMPORTED]));
        $io->writeln(sprintf('Updated: %d', $result[EventImportService::RESULT_UPDATED]));
        $io->writeln(sprintf('Skipped: %d', $result[EventImportService::RESULT_SKIPPED]));
        $io->writeln(sprintf('Failed: %d', $result[EventImportService::RESULT_FAILED]));

        if ($result[EventImportService::RESULT_FAILED] > 0) {
            $io->error('Import completed with failures.');

            return Command::FAILURE;
        }

        $io->success('Import completed successfully.');

        return Command::SUCCESS;
    }
}

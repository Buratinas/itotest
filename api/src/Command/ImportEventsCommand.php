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

        foreach ($result['errors'] as $error) {
            $io->warning(sprintf('Row %d: %s', $error['row'], $error['reason']));
        }

        $io->success(sprintf(
            'Import complete. Imported: %d, Updated: %d, Skipped: %d, Failed: %d',
            $result[EventImportService::RESULT_IMPORTED],
            $result[EventImportService::RESULT_UPDATED],
            $result[EventImportService::RESULT_SKIPPED],
            $result['failed'],
        ));

        return $result['failed'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}

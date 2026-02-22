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

#[AsCommand(name: 'app:import:events', description: 'Import events from CSV')]
final class ImportEventsCommand extends Command
{
    public function __construct(private readonly EventImportService $eventImportService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('path', InputArgument::REQUIRED, 'Path to the CSV file.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = (string) $input->getArgument('path');

        if (! is_file($path) || ! is_readable($path)) {
            $io->error(sprintf('CSV file "%s" does not exist or is not readable.', $path));

            return Command::FAILURE;
        }

        $file = new \SplFileObject($path, 'r');
        $file->setCsvControl(',', '"', '');
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);

        $header = $file->fgetcsv();
        if (false === $header || [null] === $header) {
            $io->error('CSV header row is missing.');

            return Command::FAILURE;
        }

        $normalizedHeader = array_values(array_map(
            static fn (mixed $column): string => strtolower(trim((string) $column)),
            $header,
        ));

        if ([] === array_filter($normalizedHeader, static fn (string $column): bool => '' !== $column)) {
            $io->error('CSV header row is invalid.');

            return Command::FAILURE;
        }

        $counts = [
            EventImportService::RESULT_IMPORTED => 0,
            EventImportService::RESULT_UPDATED => 0,
            EventImportService::RESULT_SKIPPED => 0,
            'failed' => 0,
        ];

        foreach ($file as $row) {
            if (! is_array($row) || [null] === $row) {
                continue;
            }

            try {
                $result = $this->eventImportService->processRow($normalizedHeader, $row);
                if (! array_key_exists($result, $counts)) {
                    $counts['failed']++;
                    continue;
                }

                $counts[$result]++;
            } catch (\Throwable $exception) {
                $counts['failed']++;
                $io->warning(sprintf('Failed to process row: %s', $exception->getMessage()));
            }
        }

        $io->success(sprintf(
            'Import complete. Imported: %d, Updated: %d, Skipped: %d, Failed: %d',
            $counts[EventImportService::RESULT_IMPORTED],
            $counts[EventImportService::RESULT_UPDATED],
            $counts[EventImportService::RESULT_SKIPPED],
            $counts['failed'],
        ));

        return Command::SUCCESS;
    }
}

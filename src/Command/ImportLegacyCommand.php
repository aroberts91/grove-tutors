<?php

declare(strict_types=1);

namespace App\Command;

use App\LegacyImport\LegacyImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:import-legacy',
    description: 'Imports the Joomla/TutorZone database (LEGACY_DATABASE_URL) into the new schema',
    help: <<<'HELP'
        Reads the legacy database read-only and writes the new schema in one transaction. Every step reconciles row
        counts and stops on an unmapped legacy value (docs/migration/data-model.md).

        The target database must be empty, or pass <info>--purge</info> to delete all existing data first.
        HELP,
)]
final readonly class ImportLegacyCommand
{
    public function __construct(private LegacyImporter $importer)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Delete all existing data in the new database before importing')]
        bool $purge = false,
        #[Option('Date the legacy copy was taken (YYYY-MM-DD); school years are read as of this date. Default: today')]
        ?string $copyTakenOn = null,
    ): int {
        $copyDate = null;
        if (null !== $copyTakenOn) {
            $copyDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $copyTakenOn);
            if (false === $copyDate) {
                $io->error('--copy-taken-on must be a date in the form YYYY-MM-DD.');

                return Command::INVALID;
            }
        }

        if ($this->importer->hasImportedData()) {
            if (!$purge) {
                $io->error('The database already contains data. Run with --purge to delete it and import again.');

                return Command::FAILURE;
            }
            $io->warning('Deleting all existing data.');
            $this->importer->purge();
        }

        $results = $this->importer->run($copyDate ?: null);

        $io->table(
            ['Step', 'Legacy rows', 'Imported', 'Merged', 'Skipped'],
            array_map(static fn ($result): array => [
                $result->step(),
                $result->legacyRows(),
                $result->importedRows(),
                self::breakdown($result->mergedRows()),
                self::breakdown($result->skippedRows()),
            ], $results),
        );

        $notes = array_merge(...array_map(static fn ($result): array => $result->notes(), $results));
        if ([] !== $notes) {
            $io->section('Notes');
            $io->listing($notes);
        }
        $io->success('Import complete; every step reconciled.');

        return Command::SUCCESS;
    }

    /**
     * @param array<string, int> $rows
     */
    private static function breakdown(array $rows): string
    {
        if ([] === $rows) {
            return '0';
        }

        return implode("\n", array_map(static fn (string $reason, int $count): string => \sprintf('%d %s', $count, $reason), array_keys($rows), $rows));
    }
}

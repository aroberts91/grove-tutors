<?php

declare(strict_types=1);

namespace App\LegacyImport;

/**
 * Row accounting for one step. Every legacy row must end up imported, merged into another record, or skipped with a
 * reason; anything else is a reconciliation failure.
 */
final class StepResult
{
    private int $legacyRows = 0;
    private int $imported   = 0;
    /** @var array<string, int> */
    private array $merged = [];
    /** @var array<string, int> */
    private array $skipped = [];
    /** @var list<string> */
    private array $notes = [];

    public function __construct(private readonly string $step)
    {
    }

    public function read(int $rows = 1): void
    {
        $this->legacyRows += $rows;
    }

    public function imported(int $rows = 1): void
    {
        $this->imported += $rows;
    }

    public function merged(string $reason, int $rows = 1): void
    {
        $this->merged[$reason] = ($this->merged[$reason] ?? 0) + $rows;
    }

    public function skipped(string $reason, int $rows = 1): void
    {
        $this->skipped[$reason] = ($this->skipped[$reason] ?? 0) + $rows;
    }

    public function note(string $note): void
    {
        $this->notes[] = $note;
    }

    public function step(): string
    {
        return $this->step;
    }

    public function legacyRows(): int
    {
        return $this->legacyRows;
    }

    public function importedRows(): int
    {
        return $this->imported;
    }

    /**
     * @return array<string, int>
     */
    public function mergedRows(): array
    {
        return $this->merged;
    }

    /**
     * @return array<string, int>
     */
    public function skippedRows(): array
    {
        return $this->skipped;
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return $this->notes;
    }

    /**
     * @param int $storedRows rows of this step's main entity found in the new database after flushing
     */
    public function reconcile(int $storedRows): void
    {
        $accounted = $this->imported + array_sum($this->merged) + array_sum($this->skipped);
        if ($accounted !== $this->legacyRows) {
            throw new ReconciliationFailed(\sprintf('%s: %d legacy rows read but %d accounted for.', $this->step, $this->legacyRows, $accounted));
        }
        if ($storedRows !== $this->imported) {
            throw new ReconciliationFailed(\sprintf('%s: %d rows imported but %d stored.', $this->step, $this->imported, $storedRows));
        }
    }
}

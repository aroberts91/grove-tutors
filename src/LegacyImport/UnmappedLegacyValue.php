<?php

declare(strict_types=1);

namespace App\LegacyImport;

/**
 * A legacy value with no agreed mapping. Stops the import so new spellings are never imported silently (D18).
 */
final class UnmappedLegacyValue extends \RuntimeException
{
    public static function for(string $field, string $value): self
    {
        return new self(\sprintf('Unmapped legacy value in %s: "%s". Add it to the mapping in src/LegacyImport/Mapping.', $field, $value));
    }
}

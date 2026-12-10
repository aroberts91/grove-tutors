<?php

declare(strict_types=1);

namespace App\LegacyImport;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * One stage of the legacy import. Steps run in the order of their priority (highest first) inside one transaction.
 */
#[AutoconfigureTag('app.legacy_import_step')]
interface ImportStep
{
    public function name(): string;

    public function run(ImportContext $context): StepResult;
}

<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

/**
 * School qualification stage of a tutor's grade (legacy type 1416 / 1618).
 */
enum QualificationStage: string
{
    case Gcse   = 'gcse';
    case ALevel = 'a_level';

    public function label(): string
    {
        return match ($this) {
            self::Gcse   => 'Age 14-16 (GCSE)',
            self::ALevel => 'Age 16-18 (A-Level)',
        };
    }
}

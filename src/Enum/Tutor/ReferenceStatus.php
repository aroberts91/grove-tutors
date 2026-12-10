<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum ReferenceStatus: string
{
    case DetailsRequested = 'details_requested';
    case Requested1       = 'requested_1';
    case Requested2       = 'requested_2';
    case Positive         = 'positive';
    case Negative         = 'negative';

    public function label(): string
    {
        return match ($this) {
            self::DetailsRequested => 'Details Requested',
            self::Requested1       => 'Reference Requested (1)',
            self::Requested2       => 'Reference Requested (2)',
            self::Positive         => 'Positive',
            self::Negative         => 'Negative',
        };
    }
}

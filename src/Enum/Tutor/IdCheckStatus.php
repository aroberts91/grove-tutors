<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum IdCheckStatus: string
{
    case Requested = 'requested';
    case Checked   = 'checked';

    public function label(): string
    {
        return match ($this) {
            self::Requested => '1) ID Requested',
            self::Checked   => '2) ID Checked',
        };
    }
}

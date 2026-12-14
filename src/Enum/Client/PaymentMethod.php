<?php

declare(strict_types=1);

namespace App\Enum\Client;

enum PaymentMethod: string
{
    case Bacs   = 'bacs';
    case Card   = 'card';
    case Cheque = 'cheque';

    public function label(): string
    {
        return match ($this) {
            self::Bacs   => 'BACS',
            self::Card   => 'Card',
            self::Cheque => 'Cheque',
        };
    }
}

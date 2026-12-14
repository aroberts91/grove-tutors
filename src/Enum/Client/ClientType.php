<?php

declare(strict_types=1);

namespace App\Enum\Client;

enum ClientType: string
{
    case Family  = 'family';
    case Student = 'student';
    case School  = 'school';
    case Company = 'company';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}

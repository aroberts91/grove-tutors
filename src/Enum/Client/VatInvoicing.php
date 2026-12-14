<?php

declare(strict_types=1);

namespace App\Enum\Client;

/**
 * Which VAT invoice layout a client receives once Grove Tutors is VAT registered (legacy branch
 * feature/invoice-updates, VAT_INVOICING_PLAN.md).
 */
enum VatInvoicing: string
{
    case Simplified = 'simplified';
    case Full       = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Simplified => 'Simplified VAT Invoice',
            self::Full       => 'Full VAT Invoice',
        };
    }
}

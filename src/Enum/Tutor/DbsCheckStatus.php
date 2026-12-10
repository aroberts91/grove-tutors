<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum DbsCheckStatus: string
{
    case ApplicationRequested = 'application_requested';
    case IdRequested          = 'id_requested';
    case IdChecked            = 'id_checked';
    case CertificateRequested = 'certificate_requested';
    case CertificateChecked   = 'certificate_checked';

    public function label(): string
    {
        return match ($this) {
            self::ApplicationRequested => '1) Application Requested',
            self::IdRequested          => '2) ID Requested',
            self::IdChecked            => '3) ID Checked',
            self::CertificateRequested => '4) Certificate Requested',
            self::CertificateChecked   => '5) Certificate Checked',
        };
    }
}

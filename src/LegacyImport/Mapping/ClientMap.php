<?php

declare(strict_types=1);

namespace App\LegacyImport\Mapping;

use App\Enum\Client\ClientType;
use App\Enum\Client\InvoiceRecipient;
use App\Enum\Client\PaymentMethod;
use App\Enum\Client\VatInvoicing;
use App\Enum\Flag;
use App\Enum\Gender;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\UnmappedLegacyValue;

/**
 * tz_clients / tz_tutees codes, as offered on view_client.php, view_client_insights.php and edit_student.php.
 */
final readonly class ClientMap
{
    public static function type(?string $value): ?ClientType
    {
        return match (LegacyValue::text($value)) {
            null      => null,
            'Family'  => ClientType::Family,
            'Student' => ClientType::Student,
            'School'  => ClientType::School,
            'Company' => ClientType::Company,
            default   => throw UnmappedLegacyValue::for('tz_clients.client_type', (string)$value),
        };
    }

    /**
     * The billing form lists BACS first and pre-selects it when nothing is stored, so an empty value is BACS.
     */
    public static function paymentMethod(?string $value): PaymentMethod
    {
        return match (LegacyValue::text($value)) {
            null, 'BACS' => PaymentMethod::Bacs,
            'Card'       => PaymentMethod::Card,
            'Cheque'     => PaymentMethod::Cheque,
            default      => throw UnmappedLegacyValue::for('tz_clients.payment_method', (string)$value),
        };
    }

    public static function vatInvoicing(?string $value): VatInvoicing
    {
        return match (LegacyValue::text($value)) {
            null, 'Simplified VAT Invoice' => VatInvoicing::Simplified,
            'Full VAT Invoice'             => VatInvoicing::Full,
            default                        => throw UnmappedLegacyValue::for('tz_clients.vat_invoicing', (string)$value),
        };
    }

    /**
     * No stored choice means the default: the primary email only.
     *
     * @return list<InvoiceRecipient>
     */
    public static function invoiceRecipients(?string $value): array
    {
        $recipients = array_map(
            static fn (string $recipient): InvoiceRecipient => InvoiceRecipient::tryFrom($recipient) ?? throw UnmappedLegacyValue::for('tz_clients.invoice_recipient', (string)$value),
            LegacyValue::jsonList($value, 'tz_clients.invoice_recipient'),
        );

        return [] === $recipients ? [InvoiceRecipient::Primary] : $recipients;
    }

    public static function flag(?string $value): Flag
    {
        return match (LegacyValue::text($value)) {
            null     => Flag::None,
            'orange' => Flag::Orange,
            'red'    => Flag::Red,
            default  => throw UnmappedLegacyValue::for('tz_clients.flag', (string)$value),
        };
    }

    public static function gender(?string $value): ?Gender
    {
        return match (strtolower((string)LegacyValue::text($value))) {
            ''       => null,
            'female' => Gender::Female,
            'male'   => Gender::Male,
            default  => throw UnmappedLegacyValue::for('tz_tutees.gender', (string)$value),
        };
    }
}

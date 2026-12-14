<?php

declare(strict_types=1);

namespace App\LegacyImport\Step;

use App\Entity\Client\Client;
use App\Entity\Embeddable\Address;
use App\LegacyImport\ImportContext;
use App\LegacyImport\ImportStep;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\Mapping\ClientMap;
use App\LegacyImport\StepResult;
use App\LegacyImport\UnmappedLegacyValue;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Clients (tz_clients). Invoice-sharing partners are linked in a second pass, once every client exists.
 */
#[AsTaggedItem(priority: 50)]
final readonly class ClientsStep implements ImportStep
{
    /** Columns no current form writes (data-model.md §6, Q7), kept read-only in legacyData, in this order. */
    private const array LEGACY_COLUMNS = [
        'active', 'difficulty_level', 'engagement_level', 'testimonial_requested', 'testimonial_received', 'location',
    ];

    public function name(): string
    {
        return 'clients';
    }

    public function run(ImportContext $context): StepResult
    {
        $result = new StepResult($this->name());
        $rows   = $context->rows('SELECT * FROM tz_clients ORDER BY id');

        foreach ($rows as $row) {
            $result->read();
            $addressUse = LegacyValue::jsonList($row['use_address_type'], 'tz_clients.use_address_type');
            $legacyData = [];
            foreach (self::LEGACY_COLUMNS as $column) {
                $value = LegacyValue::text($row[$column]);
                if (null !== $value) {
                    $legacyData[$column] = $value;
                }
            }
            $firstContactYear = LegacyValue::int($row['first_contact_year']);

            $context->clients[(int)$row['id']] = $context->persist(Client::imported(
                (int)$row['id'],
                trim((string)$row['contact_name']),
                (string)LegacyValue::text($row['email']),
                [
                    'secondaryEmail'            => LegacyValue::text($row['additional_email']),
                    'phone'                     => LegacyValue::text($row['telephone1']),
                    'secondaryPhone'            => LegacyValue::text($row['telephone2']),
                    'homeAddress'               => new Address(
                        LegacyValue::text($row['address1']),
                        LegacyValue::text($row['address2']),
                        LegacyValue::text($row['address3']),
                        LegacyValue::text($row['town']),
                        LegacyValue::text($row['county']),
                        LegacyValue::text($row['postcode']),
                    ),
                    'homeTownConfirmed'         => 'ready' === $row['town_ready'],
                    'homeMilesToStation'        => self::miles($row['proximity_to_train_station']),
                    'homeAddressUsedForBilling' => \in_array('billing', $addressUse, true),
                    // Tuition address fields are only used when "Add Tuition Address" is ticked.
                    'tuitionAddress'            => \in_array('tuition', $addressUse, true) ? new Address(
                        LegacyValue::text($row['tuition_address1']),
                        LegacyValue::text($row['tuition_address2']),
                        LegacyValue::text($row['tuition_address3']),
                        LegacyValue::text($row['tuition_town']),
                        LegacyValue::text($row['tuition_county']),
                        LegacyValue::text($row['tuition_postcode']),
                    ) : null,
                    'tuitionTownConfirmed'      => 'ready' === $row['tuition_town_ready'],
                    'tuitionMilesToStation'     => self::miles($row['tuition_proximity_to_train_station']),
                    'type'                      => ClientMap::type($row['client_type']),
                    'typeConfirmed'             => 'ready' === $row['client_type_ready'],
                    'referralSource'            => LegacyValue::text($row['referral_point']),
                    'firstContactYear'          => 0 === $firstContactYear ? null : $firstContactYear,
                    'paymentMethod'             => ClientMap::paymentMethod($row['payment_method']),
                    'stripeCustomerId'          => LegacyValue::text($row['stripe_customer_id']),
                    'vatInvoicing'              => ClientMap::vatInvoicing($row['vat_invoicing']),
                    'invoiceRecipients'         => ClientMap::invoiceRecipients($row['invoice_recipient']),
                    'consultant'                => $context->staff($row['consultant'], 'tz_clients.consultant'),
                    'consultantNotesDate'       => LegacyValue::date($row['date']),
                    'consultantNotes'           => LegacyValue::text($row['notes_consultant']),
                    'flag'                      => ClientMap::flag($row['flag']),
                    'notes'                     => LegacyValue::text($row['extra']),
                    'legacyData'                => $legacyData,
                ],
            ));
            $result->imported();
        }

        foreach ($rows as $row) {
            $partnerId = (int)$row['invoice_share_client_id'];
            if (0 !== $partnerId) {
                $context->clients[(int)$row['id']]->shareInvoicesWith(
                    $context->clients[$partnerId] ?? throw new UnmappedLegacyValue(\sprintf('Client %s shares invoices with unknown client %d.', (string)$row['id'], $partnerId)),
                );
            }
        }

        $context->em->flush();
        $result->reconcile($context->count(Client::class));

        return $result;
    }

    /**
     * 0.0 was the form's empty value.
     */
    private static function miles(?string $value): ?string
    {
        $value = LegacyValue::text($value);

        return null === $value || 0.0 === (float)$value ? null : $value;
    }
}

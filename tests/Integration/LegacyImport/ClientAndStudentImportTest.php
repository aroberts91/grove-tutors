<?php

declare(strict_types=1);

namespace App\Tests\Integration\LegacyImport;

use App\Entity\Client\Client;
use App\Entity\Client\Student;
use App\Enum\Client\ClientType;
use App\Enum\Client\InvoiceRecipient;
use App\Enum\Client\PaymentMethod;
use App\Enum\Client\VatInvoicing;
use App\Enum\Flag;
use App\Enum\Gender;
use App\LegacyImport\LegacyImporter;
use App\LegacyImport\UnmappedLegacyValue;
use App\Tests\Support\LegacyFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ClientAndStudentImportTest extends KernelTestCase
{
    private LegacyFixtures $legacy;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->legacy = new LegacyFixtures(self::getContainer()->get('doctrine.dbal.legacy_connection'));
        $this->em     = self::getContainer()->get(EntityManagerInterface::class);
        $this->legacy->user(99, 'Nick Joyce', 'nick@example.com', [10, 13]);
        $this->legacy->user(1682, 'Isabelle Cooke', 'isabelle@example.com', [13]);
    }

    public function testClientDetailsAndBillingSettingsAreImported(): void
    {
        $this->client(1609, [
            'contact_name'                       => ' Emma Parent ',
            'email'                              => 'emma@example.com',
            'additional_email'                   => 'dad@example.com',
            'telephone1'                         => '07700 900001',
            'address1'                           => '2 Park Road',
            'town'                               => 'Ascot',
            'county'                             => 'Berkshire',
            'postcode'                           => 'SL5 7AA',
            'town_ready'                         => 'ready',
            'proximity_to_train_station'         => '1.5',
            'use_address_type'                   => '["billing","tuition"]',
            'tuition_address1'                   => '9 School Lane',
            'tuition_town'                       => 'Windsor',
            'tuition_postcode'                   => 'SL4 2BB',
            'client_type'                        => 'Family',
            'client_type_ready'                  => 'ready',
            'referral_point'                     => 'Search Engine',
            'payment_method'                     => 'Card',
            'stripe_customer_id'                 => 'cus_TEST123',
            'vat_invoicing'                      => 'Full VAT Invoice',
            'invoice_recipient'                  => '["primary","secondary"]',
            'consultant'                         => '99',
            'date'                               => '2025-05-02',
            'notes_consultant'                   => 'Prefers email',
            'flag'                               => 'orange',
            'extra'                              => 'Twins',
            'first_contact_year'                 => 2019,
            'active'                             => 1,
            'difficulty_level'                   => 'Low',
        ]);

        $this->import();

        $client = $this->clientByLegacyId(1609);
        self::assertSame('Emma Parent', $client->getName());
        self::assertSame('emma@example.com', $client->getEmail());
        self::assertSame('dad@example.com', $client->getSecondaryEmail());
        self::assertSame('Berkshire', $client->getHomeAddress()->getCounty());
        self::assertTrue($client->isHomeTownConfirmed());
        self::assertSame('1.5', $client->getHomeMilesToStation());
        self::assertTrue($client->usesHomeAddressForBilling());
        self::assertSame('Windsor', $client->getTuitionAddress()?->getTown());
        self::assertSame(ClientType::Family, $client->getType());
        self::assertTrue($client->isTypeConfirmed());
        self::assertSame(PaymentMethod::Card, $client->getPaymentMethod());
        self::assertSame('cus_TEST123', $client->getStripeCustomerId());
        self::assertSame(VatInvoicing::Full, $client->getVatInvoicing());
        self::assertSame([InvoiceRecipient::Primary, InvoiceRecipient::Secondary], $client->getInvoiceRecipients());
        self::assertSame('Nick Joyce', $client->getConsultant()?->getName());
        self::assertSame('2025-05-02', $client->getConsultantNotesDate()?->format('Y-m-d'));
        self::assertSame('Prefers email', $client->getConsultantNotes());
        self::assertSame(Flag::Orange, $client->getFlag());
        self::assertSame('Twins', $client->getNotes());
        self::assertSame(2019, $client->getFirstContactYear());
        self::assertSame(['active' => '1', 'difficulty_level' => 'Low'], $client->getLegacyData());
    }

    public function testDefaultsFollowWhatTheLegacyFormsShowed(): void
    {
        // An unset payment method was shown (and saved) as BACS; first_contact_year 0 means not recorded; no
        // tuition address unless "Add Tuition Address" was ticked; no invoice recipient means the primary email.
        $this->client(10, ['payment_method' => null, 'first_contact_year' => 0, 'use_address_type' => null, 'tuition_town' => 'Old Town']);

        $this->import();

        $client = $this->clientByLegacyId(10);
        self::assertSame(PaymentMethod::Bacs, $client->getPaymentMethod());
        self::assertNull($client->getFirstContactYear());
        self::assertNull($client->getTuitionAddress());
        self::assertFalse($client->usesHomeAddressForBilling());
        self::assertSame([InvoiceRecipient::Primary], $client->getInvoiceRecipients());
        self::assertSame(VatInvoicing::Simplified, $client->getVatInvoicing());
        self::assertSame(Flag::None, $client->getFlag());
    }

    public function testSharedInvoicesPointAtThePartnerClient(): void
    {
        $this->client(1165);
        $this->client(1200, ['invoice_share_client_id' => 1165]);

        $this->import();

        self::assertSame(1165, $this->clientByLegacyId(1200)->getInvoiceSharePartner()?->getLegacyId());
        self::assertNull($this->clientByLegacyId(1165)->getInvoiceSharePartner());
    }

    public function testStudentsKeepTheirDetailsAndYearGroup(): void
    {
        $this->client(1609);
        $this->legacy->insert('tz_tutees', [
            'id'               => 2001,
            'client_id'        => 1609,
            'student_name'     => 'Lily Parent',
            'dob'              => 1294099200, // 2011-01-04
            'gender'           => 'Female',
            'school'           => 'Windsor Girls',
            'school_year'      => 10,
            'sen'              => 'ADHD,Dyslexia',
            'semh'             => 'anxiety',
            'notes_date'       => '2026-02-01',
            'notes_consultant' => '1682',
            'extra'            => 'Loves poetry',
            'skype_id'         => 'lily.p',
            'mobile'           => '07700 900002',
            'active'           => 1,
        ]);
        $this->legacy->insert('tz_tutees', ['id' => 2002, 'client_id' => 1609, 'student_name' => 'Sam Parent', 'school_year' => 0, 'notes_consultant' => 'Nick Joyce']);

        $this->import(new \DateTimeImmutable('2026-12-10'));

        $lily = $this->studentByLegacyId(2001);
        self::assertSame(1609, $lily->getClient()->getLegacyId());
        self::assertSame('Lily Parent', $lily->getName());
        self::assertSame('2011-01-04', $lily->getDateOfBirth()?->format('Y-m-d'));
        self::assertSame(Gender::Female, $lily->getGender());
        self::assertNotNull($lily->getSchoolYear());
        self::assertSame('Year 10', $lily->getSchoolYear()->labelIn(2026));
        self::assertSame('Year 11', $lily->getSchoolYear()->labelIn(2027), 'the copy was taken in academic year 2026/27');
        self::assertSame(['ADHD', 'Dyslexia'], $lily->getSen());
        self::assertSame(['anxiety'], $lily->getSemh());
        self::assertSame('Isabelle Cooke', $lily->getConsultantNotesBy()?->getName());
        self::assertSame('Loves poetry', $lily->getNotes());
        self::assertSame(['active' => '1'], $lily->getLegacyData());

        $sam = $this->studentByLegacyId(2002);
        self::assertNull($sam->getSchoolYear(), 'school year 0 means not recorded');
        self::assertSame('Nick Joyce', $sam->getConsultantNotesBy()?->getName());
    }

    public function testAnUnknownConsultantStopsTheImport(): void
    {
        $this->client(1609, ['consultant' => '4242']);

        $this->expectException(UnmappedLegacyValue::class);
        $this->expectExceptionMessage('tz_clients.consultant: "4242"');

        $this->import();
    }

    /**
     * @param array<string, scalar|null> $row
     */
    private function client(int $id, array $row = []): void
    {
        $this->legacy->insert('tz_clients', [
            'id'           => $id,
            'contact_name' => "Client $id",
            'email'        => "client$id@example.com",
            ...$row,
        ]);
    }

    private function import(?\DateTimeImmutable $copyTakenOn = null): void
    {
        self::getContainer()->get(LegacyImporter::class)->run($copyTakenOn ?? new \DateTimeImmutable('2026-12-10'));
        $this->em->clear();
    }

    private function clientByLegacyId(int $legacyId): Client
    {
        $client = $this->em->getRepository(Client::class)->findOneBy(['legacyId' => $legacyId]);
        self::assertNotNull($client, "client $legacyId");

        return $client;
    }

    private function studentByLegacyId(int $legacyId): Student
    {
        $student = $this->em->getRepository(Student::class)->findOneBy(['legacyId' => $legacyId]);
        self::assertNotNull($student, "student $legacyId");

        return $student;
    }
}

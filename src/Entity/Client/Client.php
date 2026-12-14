<?php

declare(strict_types=1);

namespace App\Entity\Client;

use App\Entity\Embeddable\Address;
use App\Entity\StaffMember;
use App\Enum\Client\ClientType;
use App\Enum\Client\InvoiceRecipient;
use App\Enum\Client\PaymentMethod;
use App\Enum\Client\VatInvoicing;
use App\Enum\Flag;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The parent, adult student, school or company that books tuition and pays the invoices. Whether a client is active
 * follows from its arrangements; there is no separate flag (the legacy column was not used by any list).
 */
#[ORM\Entity]
class Client
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    /** tz_clients.id; never set for new clients (D18). */
    #[ORM\Column(unique: true, nullable: true)]
    private readonly ?int $legacyId;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $secondaryEmail = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $secondaryPhone = null;

    #[ORM\Embedded(class: Address::class)]
    private Address $homeAddress;

    /** A consultant has checked the town; required before a job can be shared with tutors. */
    #[ORM\Column]
    private bool $homeTownConfirmed = false;

    #[ORM\Column(type: Types::DECIMAL, precision: 4, scale: 1, nullable: true)]
    private ?string $homeMilesToStation = null;

    /** "Use Billing Address": the home address is where tuition takes place. */
    #[ORM\Column]
    private bool $homeAddressUsedForBilling = false;

    #[ORM\Column]
    private bool $hasTuitionAddress = false;

    #[ORM\Embedded(class: Address::class)]
    private Address $tuitionAddress;

    #[ORM\Column]
    private bool $tuitionTownConfirmed = false;

    #[ORM\Column(type: Types::DECIMAL, precision: 4, scale: 1, nullable: true)]
    private ?string $tuitionMilesToStation = null;

    #[ORM\Column(nullable: true, enumType: ClientType::class)]
    private ?ClientType $type = null;

    /** A consultant has checked the client type; required before a job can be shared with tutors. */
    #[ORM\Column]
    private bool $typeConfirmed = false;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $referralSource = null;

    #[ORM\Column(nullable: true)]
    private ?int $firstContactYear = null;

    #[ORM\Column(enumType: PaymentMethod::class)]
    private PaymentMethod $paymentMethod = PaymentMethod::Bacs;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $stripeCustomerId = null;

    /** Another client who pays half of each invoice (legacy "invoice sharing"). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Client $invoiceSharePartner = null;

    #[ORM\Column(enumType: VatInvoicing::class)]
    private VatInvoicing $vatInvoicing = VatInvoicing::Simplified;

    /** @var list<value-of<InvoiceRecipient>> */
    #[ORM\Column(type: Types::JSON)]
    private array $invoiceRecipients = [InvoiceRecipient::Primary->value];

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?StaffMember $consultant = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $consultantNotesDate = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $consultantNotes = null;

    #[ORM\Column(enumType: Flag::class)]
    private Flag $flag = Flag::None;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * Superseded legacy values kept read-only for admins (D18).
     *
     * @var array<string, scalar>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $legacyData = [];

    public function __construct(string $name, string $email, ?int $legacyId = null)
    {
        $this->name           = $name;
        $this->email          = mb_strtolower(trim($email));
        $this->legacyId       = $legacyId;
        $this->homeAddress    = new Address();
        $this->tuitionAddress = new Address();
    }

    /**
     * Copies a legacy tz_clients row, already decoded by the importer.
     *
     * @param array{
     *     secondaryEmail: ?string, phone: ?string, secondaryPhone: ?string, homeAddress: Address,
     *     homeTownConfirmed: bool, homeMilesToStation: ?string, homeAddressUsedForBilling: bool,
     *     tuitionAddress: ?Address, tuitionTownConfirmed: bool, tuitionMilesToStation: ?string, type: ?ClientType,
     *     typeConfirmed: bool, referralSource: ?string, firstContactYear: ?int, paymentMethod: PaymentMethod,
     *     stripeCustomerId: ?string, vatInvoicing: VatInvoicing, invoiceRecipients: list<InvoiceRecipient>,
     *     consultant: ?StaffMember, consultantNotesDate: ?\DateTimeImmutable, consultantNotes: ?string, flag: Flag,
     *     notes: ?string, legacyData: array<string, scalar>
     * } $data
     */
    public static function imported(int $legacyId, string $name, string $email, array $data): self
    {
        $client                            = new self($name, $email, $legacyId);
        $client->secondaryEmail            = $data['secondaryEmail'];
        $client->phone                     = $data['phone'];
        $client->secondaryPhone            = $data['secondaryPhone'];
        $client->homeAddress               = $data['homeAddress'];
        $client->homeTownConfirmed         = $data['homeTownConfirmed'];
        $client->homeMilesToStation        = $data['homeMilesToStation'];
        $client->homeAddressUsedForBilling = $data['homeAddressUsedForBilling'];
        $client->hasTuitionAddress         = null !== $data['tuitionAddress'];
        $client->tuitionAddress            = $data['tuitionAddress'] ?? new Address();
        $client->tuitionTownConfirmed      = $data['tuitionTownConfirmed'];
        $client->tuitionMilesToStation     = $data['tuitionMilesToStation'];
        $client->type                      = $data['type'];
        $client->typeConfirmed             = $data['typeConfirmed'];
        $client->referralSource            = $data['referralSource'];
        $client->firstContactYear          = $data['firstContactYear'];
        $client->paymentMethod             = $data['paymentMethod'];
        $client->stripeCustomerId          = $data['stripeCustomerId'];
        $client->vatInvoicing              = $data['vatInvoicing'];
        $client->invoiceRecipients         = array_map(static fn (InvoiceRecipient $recipient): string => $recipient->value, $data['invoiceRecipients']);
        $client->consultant                = $data['consultant'];
        $client->consultantNotesDate       = $data['consultantNotesDate'];
        $client->consultantNotes           = $data['consultantNotes'];
        $client->flag                      = $data['flag'];
        $client->notes                     = $data['notes'];
        $client->legacyData                = $data['legacyData'];

        return $client;
    }

    /** Null until the entity is first flushed. */
    public function getId(): ?int
    {
        return $this->id ?? null;
    }

    public function getLegacyId(): ?int
    {
        return $this->legacyId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getSecondaryEmail(): ?string
    {
        return $this->secondaryEmail;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getSecondaryPhone(): ?string
    {
        return $this->secondaryPhone;
    }

    public function getHomeAddress(): Address
    {
        return $this->homeAddress;
    }

    public function isHomeTownConfirmed(): bool
    {
        return $this->homeTownConfirmed;
    }

    public function getHomeMilesToStation(): ?string
    {
        return $this->homeMilesToStation;
    }

    public function usesHomeAddressForBilling(): bool
    {
        return $this->homeAddressUsedForBilling;
    }

    public function getTuitionAddress(): ?Address
    {
        return $this->hasTuitionAddress ? $this->tuitionAddress : null;
    }

    public function isTuitionTownConfirmed(): bool
    {
        return $this->tuitionTownConfirmed;
    }

    public function getTuitionMilesToStation(): ?string
    {
        return $this->tuitionMilesToStation;
    }

    public function getType(): ?ClientType
    {
        return $this->type;
    }

    public function isTypeConfirmed(): bool
    {
        return $this->typeConfirmed;
    }

    public function getReferralSource(): ?string
    {
        return $this->referralSource;
    }

    public function getFirstContactYear(): ?int
    {
        return $this->firstContactYear;
    }

    public function getPaymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function getStripeCustomerId(): ?string
    {
        return $this->stripeCustomerId;
    }

    public function getInvoiceSharePartner(): ?self
    {
        return $this->invoiceSharePartner;
    }

    public function shareInvoicesWith(?self $partner): void
    {
        if ($partner === $this) {
            throw new \InvalidArgumentException('A client cannot share invoices with itself.');
        }
        $this->invoiceSharePartner = $partner;
    }

    public function getVatInvoicing(): VatInvoicing
    {
        return $this->vatInvoicing;
    }

    /**
     * @return list<InvoiceRecipient>
     */
    public function getInvoiceRecipients(): array
    {
        return array_map(static fn (string $recipient): InvoiceRecipient => InvoiceRecipient::from($recipient), $this->invoiceRecipients);
    }

    public function getConsultant(): ?StaffMember
    {
        return $this->consultant;
    }

    public function getConsultantNotesDate(): ?\DateTimeImmutable
    {
        return $this->consultantNotesDate;
    }

    public function getConsultantNotes(): ?string
    {
        return $this->consultantNotes;
    }

    public function getFlag(): Flag
    {
        return $this->flag;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /**
     * @return array<string, scalar>
     */
    public function getLegacyData(): array
    {
        return $this->legacyData;
    }
}

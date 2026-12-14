<?php

declare(strict_types=1);

namespace App\Entity\Client;

use App\Entity\StaffMember;
use App\Enum\Gender;
use App\ValueObject\SchoolYear;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A student a client books tuition for (legacy "tutee").
 */
#[ORM\Entity]
class Student
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    /** tz_tutees.id; never set for new students (D18). */
    #[ORM\Column(unique: true, nullable: true)]
    private readonly ?int $legacyId;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private readonly Client $client;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateOfBirth = null;

    #[ORM\Column(nullable: true, enumType: Gender::class)]
    private ?Gender $gender = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $school = null;

    /** Year group code (see SchoolYear) and the academic year it was recorded for. */
    #[ORM\Column(nullable: true)]
    private ?int $yearGroup = null;

    #[ORM\Column(nullable: true)]
    private ?int $yearGroupRecordedFor = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $sen = [];

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $semh = [];

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $mobile = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $skypeId = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $consultantNotesDate = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?StaffMember $consultantNotesBy = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * Superseded legacy values kept read-only for admins (D18).
     *
     * @var array<string, scalar>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $legacyData = [];

    public function __construct(Client $client, string $name, ?int $legacyId = null)
    {
        $this->client   = $client;
        $this->name     = $name;
        $this->legacyId = $legacyId;
    }

    /**
     * Copies a legacy tz_tutees row, already decoded by the importer.
     *
     * @param array{
     *     dateOfBirth: ?\DateTimeImmutable, gender: ?Gender, school: ?string, schoolYear: ?SchoolYear,
     *     sen: list<string>, semh: list<string>, mobile: ?string, skypeId: ?string,
     *     consultantNotesDate: ?\DateTimeImmutable, consultantNotesBy: ?StaffMember, notes: ?string,
     *     legacyData: array<string, scalar>
     * } $data
     */
    public static function imported(int $legacyId, Client $client, string $name, array $data): self
    {
        $student                       = new self($client, $name, $legacyId);
        $student->dateOfBirth          = $data['dateOfBirth'];
        $student->gender               = $data['gender'];
        $student->school               = $data['school'];
        $student->yearGroup            = $data['schoolYear']?->yearGroup;
        $student->yearGroupRecordedFor = $data['schoolYear']?->recordedForAcademicYear;
        $student->sen                  = $data['sen'];
        $student->semh                 = $data['semh'];
        $student->mobile               = $data['mobile'];
        $student->skypeId              = $data['skypeId'];
        $student->consultantNotesDate  = $data['consultantNotesDate'];
        $student->consultantNotesBy    = $data['consultantNotesBy'];
        $student->notes                = $data['notes'];
        $student->legacyData           = $data['legacyData'];

        return $student;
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

    public function getClient(): Client
    {
        return $this->client;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDateOfBirth(): ?\DateTimeImmutable
    {
        return $this->dateOfBirth;
    }

    public function getGender(): ?Gender
    {
        return $this->gender;
    }

    public function getSchool(): ?string
    {
        return $this->school;
    }

    public function getSchoolYear(): ?SchoolYear
    {
        return null === $this->yearGroup || null === $this->yearGroupRecordedFor
            ? null
            : new SchoolYear($this->yearGroup, $this->yearGroupRecordedFor);
    }

    /**
     * @return list<string>
     */
    public function getSen(): array
    {
        return $this->sen;
    }

    /**
     * @return list<string>
     */
    public function getSemh(): array
    {
        return $this->semh;
    }

    public function getMobile(): ?string
    {
        return $this->mobile;
    }

    public function getSkypeId(): ?string
    {
        return $this->skypeId;
    }

    public function getConsultantNotesDate(): ?\DateTimeImmutable
    {
        return $this->consultantNotesDate;
    }

    public function getConsultantNotesBy(): ?StaffMember
    {
        return $this->consultantNotesBy;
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

<?php

declare(strict_types=1);

namespace App\Entity\Tutor;

use App\Entity\Embeddable\Address;
use App\Entity\User;
use App\Enum\Tutor\Gender;
use App\Enum\Tutor\TeachingExperience;
use App\Enum\Tutor\TutoringExperience;
use App\Enum\Tutor\TutorStatus;
use App\Enum\Tutor\TutorType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Tutor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    /** tz_tutors.id; never set for new tutors (D18). */
    #[ORM\Column(unique: true, nullable: true)]
    private readonly ?int $legacyId;

    /** Joomla user id that legacy tables (tz_arr.tutor_id, tz_sessions.tutor_id, ...) use to point at the tutor. */
    #[ORM\Column(unique: true, nullable: true)]
    private readonly ?int $legacyUserId;

    #[ORM\OneToOne(cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false)]
    private readonly User $user;

    #[ORM\Column(enumType: TutorStatus::class)]
    private TutorStatus $status;

    /** Tutor's own "available for new students" switch. */
    #[ORM\Column]
    private bool $available = true;

    #[ORM\Column(nullable: true, enumType: TutorType::class)]
    private ?TutorType $type = null;

    #[ORM\Column(nullable: true, enumType: TutoringExperience::class)]
    private ?TutoringExperience $tutoringExperience = null;

    #[ORM\Column(nullable: true, enumType: TeachingExperience::class)]
    private ?TeachingExperience $teachingExperience = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateOfBirth = null;

    #[ORM\Column(nullable: true, enumType: Gender::class)]
    private ?Gender $gender = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nationality = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $country = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Embedded(class: Address::class)]
    private Address $address;

    /** Second area the tutor can cover for face-to-face tuition. */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $additionalPostcode = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $referralSource = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $referrerName = null;

    #[ORM\Column(nullable: true)]
    private ?bool $offersFaceToFace = null;

    #[ORM\Column(nullable: true)]
    private ?bool $offersOnline = null;

    #[ORM\Column(nullable: true)]
    private ?bool $travelsToStudents = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $transport = [];

    /** Per-tutor hourly rate that replaces the band rate ("Face-to-Face Rate (Unique)"). */
    #[ORM\Column(nullable: true)]
    private ?int $faceToFaceRateOverridePence = null;

    /** Per-tutor hourly rate that replaces the band rate ("Online Rate (Unique)"). */
    #[ORM\Column(nullable: true)]
    private ?int $onlineRateOverridePence = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $weeklyAvailability = [];

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $termAvailability = [];

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $qualificationType14To16 = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $qualificationType16To18 = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $refereeName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $refereeType = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $refereeEmail = null;

    #[ORM\Column(nullable: true)]
    private ?bool $hasDbsCertificate = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $dbsCertificateNumber = null;

    #[ORM\Column(nullable: true)]
    private ?bool $dbsUpdateService = null;

    #[ORM\Column(nullable: true)]
    private ?bool $minimumRequirementsConfirmed = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $preferredPlatform = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $meetingLink = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $meetingId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $meetingPasscode = null;

    /** Highest "hours taught" milestone already announced (50, 100, 150, 200, then every 100). */
    #[ORM\Column(nullable: true)]
    private ?int $lastHoursMilestone = null;

    /**
     * Superseded legacy values kept read-only for admins (D18).
     *
     * @var array<string, scalar>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $legacyData = [];

    /** @var Collection<int, TutorSubject> */
    #[ORM\OneToMany(targetEntity: TutorSubject::class, mappedBy: 'tutor', cascade: ['persist'], orphanRemoval: true)]
    private Collection $subjects;

    /** @var Collection<int, TutorDegree> */
    #[ORM\OneToMany(targetEntity: TutorDegree::class, mappedBy: 'tutor', cascade: ['persist'], orphanRemoval: true)]
    private Collection $degrees;

    /** @var Collection<int, TutorQualification> */
    #[ORM\OneToMany(targetEntity: TutorQualification::class, mappedBy: 'tutor', cascade: ['persist'], orphanRemoval: true)]
    private Collection $qualifications;

    public function __construct(User $user, TutorStatus $status = TutorStatus::Registered, ?int $legacyId = null, ?int $legacyUserId = null)
    {
        $this->user           = $user;
        $this->legacyId       = $legacyId;
        $this->legacyUserId   = $legacyUserId;
        $this->status         = $status;
        $this->address        = new Address();
        $this->subjects       = new ArrayCollection();
        $this->degrees        = new ArrayCollection();
        $this->qualifications = new ArrayCollection();
    }

    /**
     * A legacy tutor account that never got a tz_tutors profile.
     */
    public static function importedWithoutProfile(User $user, int $legacyUserId): self
    {
        return new self($user, TutorStatus::Registered, null, $legacyUserId);
    }

    /**
     * Copies a legacy tz_tutors row, already decoded by the importer.
     *
     * @param array{
     *     legacyId: ?int, legacyUserId: ?int, available: bool, type: ?TutorType, tutoringExperience: ?TutoringExperience,
     *     teachingExperience: ?TeachingExperience, dateOfBirth: ?\DateTimeImmutable, gender: ?Gender, nationality: ?string,
     *     country: ?string, phone: ?string, address: Address, additionalPostcode: ?string, referralSource: ?string,
     *     referrerName: ?string, offersFaceToFace: ?bool, offersOnline: ?bool, travelsToStudents: ?bool, transport: list<string>,
     *     faceToFaceRateOverridePence: ?int, onlineRateOverridePence: ?int, weeklyAvailability: list<string>,
     *     termAvailability: list<string>, qualificationType14To16: ?string, qualificationType16To18: ?string,
     *     refereeName: ?string, refereeType: ?string, refereeEmail: ?string, hasDbsCertificate: ?bool,
     *     dbsCertificateNumber: ?string, dbsUpdateService: ?bool, minimumRequirementsConfirmed: ?bool,
     *     preferredPlatform: ?string, meetingLink: ?string, meetingId: ?string, meetingPasscode: ?string,
     *     lastHoursMilestone: ?int, legacyData: array<string, scalar>
     * } $data
     */
    public static function imported(User $user, TutorStatus $status, array $data): self
    {
        $tutor                               = new self($user, $status, $data['legacyId'], $data['legacyUserId']);
        $tutor->available                    = $data['available'];
        $tutor->type                         = $data['type'];
        $tutor->tutoringExperience           = $data['tutoringExperience'];
        $tutor->teachingExperience           = $data['teachingExperience'];
        $tutor->dateOfBirth                  = $data['dateOfBirth'];
        $tutor->gender                       = $data['gender'];
        $tutor->nationality                  = $data['nationality'];
        $tutor->country                      = $data['country'];
        $tutor->phone                        = $data['phone'];
        $tutor->address                      = $data['address'];
        $tutor->additionalPostcode           = $data['additionalPostcode'];
        $tutor->referralSource               = $data['referralSource'];
        $tutor->referrerName                 = $data['referrerName'];
        $tutor->offersFaceToFace             = $data['offersFaceToFace'];
        $tutor->offersOnline                 = $data['offersOnline'];
        $tutor->travelsToStudents            = $data['travelsToStudents'];
        $tutor->transport                    = $data['transport'];
        $tutor->faceToFaceRateOverridePence  = $data['faceToFaceRateOverridePence'];
        $tutor->onlineRateOverridePence      = $data['onlineRateOverridePence'];
        $tutor->weeklyAvailability           = $data['weeklyAvailability'];
        $tutor->termAvailability             = $data['termAvailability'];
        $tutor->qualificationType14To16      = $data['qualificationType14To16'];
        $tutor->qualificationType16To18      = $data['qualificationType16To18'];
        $tutor->refereeName                  = $data['refereeName'];
        $tutor->refereeType                  = $data['refereeType'];
        $tutor->refereeEmail                 = $data['refereeEmail'];
        $tutor->hasDbsCertificate            = $data['hasDbsCertificate'];
        $tutor->dbsCertificateNumber         = $data['dbsCertificateNumber'];
        $tutor->dbsUpdateService             = $data['dbsUpdateService'];
        $tutor->minimumRequirementsConfirmed = $data['minimumRequirementsConfirmed'];
        $tutor->preferredPlatform            = $data['preferredPlatform'];
        $tutor->meetingLink                  = $data['meetingLink'];
        $tutor->meetingId                    = $data['meetingId'];
        $tutor->meetingPasscode              = $data['meetingPasscode'];
        $tutor->lastHoursMilestone           = $data['lastHoursMilestone'];
        $tutor->legacyData                   = $data['legacyData'];

        return $tutor;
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

    public function getLegacyUserId(): ?int
    {
        return $this->legacyUserId;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getStatus(): TutorStatus
    {
        return $this->status;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function getType(): ?TutorType
    {
        return $this->type;
    }

    public function getTutoringExperience(): ?TutoringExperience
    {
        return $this->tutoringExperience;
    }

    public function getTeachingExperience(): ?TeachingExperience
    {
        return $this->teachingExperience;
    }

    public function getDateOfBirth(): ?\DateTimeImmutable
    {
        return $this->dateOfBirth;
    }

    public function getGender(): ?Gender
    {
        return $this->gender;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getAddress(): Address
    {
        return $this->address;
    }

    public function getFaceToFaceRateOverridePence(): ?int
    {
        return $this->faceToFaceRateOverridePence;
    }

    public function getOnlineRateOverridePence(): ?int
    {
        return $this->onlineRateOverridePence;
    }

    /**
     * @return list<string>
     */
    public function getTransport(): array
    {
        return $this->transport;
    }

    /**
     * @return list<string>
     */
    public function getWeeklyAvailability(): array
    {
        return $this->weeklyAvailability;
    }

    /**
     * @return list<string>
     */
    public function getTermAvailability(): array
    {
        return $this->termAvailability;
    }

    public function getLastHoursMilestone(): ?int
    {
        return $this->lastHoursMilestone;
    }

    /**
     * @return array<string, scalar>
     */
    public function getLegacyData(): array
    {
        return $this->legacyData;
    }

    /**
     * @return list<TutorSubject>
     */
    public function getSubjects(): array
    {
        return array_values($this->subjects->toArray());
    }

    public function addSubject(TutorSubject $subject): void
    {
        $this->subjects->add($subject);
    }

    /**
     * @return list<TutorDegree>
     */
    public function getDegrees(): array
    {
        return array_values($this->degrees->toArray());
    }

    public function addDegree(TutorDegree $degree): void
    {
        $this->degrees->add($degree);
    }

    /**
     * @return list<TutorQualification>
     */
    public function getQualifications(): array
    {
        return array_values($this->qualifications->toArray());
    }

    public function addQualification(TutorQualification $qualification): void
    {
        $this->qualifications->add($qualification);
    }
}

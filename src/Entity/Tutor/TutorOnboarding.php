<?php

declare(strict_types=1);

namespace App\Entity\Tutor;

use App\Entity\Lookup\Level;
use App\Entity\Lookup\Subject;
use App\Entity\StaffMember;
use App\Enum\Tutor\DbsCheckStatus;
use App\Enum\Tutor\IdCheckStatus;
use App\Enum\Tutor\IntroCallStatus;
use App\Enum\Tutor\MockLessonStatus;
use App\Enum\Tutor\OnboardingFlag;
use App\Enum\Tutor\ProfileReviewStatus;
use App\Enum\Tutor\ReferenceStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Staff record of a tutor's vetting: introductory call, meeting or mock lesson, references, profile review, ID and DBS
 * checks, plus feedback counts and flags (legacy tz_tutors_insights). Each step records its status, date, the staff
 * member and notes.
 */
#[ORM\Entity]
class TutorOnboarding
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private readonly Tutor $tutor;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $introCallDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $introCallBy = null;
    #[ORM\Column(nullable: true, enumType: IntroCallStatus::class)]
    private ?IntroCallStatus $introCallStatus = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $introCallNotes = null;

    /** "Meeting" or "Mock Lesson". */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $interviewType = null;
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $meetingDate = null;
    #[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $meetingTime = null;
    /** Venue address or "Online". */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $meetingLocation = null;
    #[ORM\ManyToOne]
    private ?StaffMember $meetingBy = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $meetingNotes = null;
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $meetingUrl = null;
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $meetingId = null;
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $meetingPasscode = null;

    #[ORM\Column(nullable: true, enumType: MockLessonStatus::class)]
    private ?MockLessonStatus $mockLessonStatus = null;
    #[ORM\ManyToOne]
    private ?Subject $mockLessonSubject = null;
    #[ORM\ManyToOne]
    private ?Level $mockLessonLevel = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $mockLessonTopic = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $mockLessonEvaluation = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $referenceDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $referenceBy = null;
    #[ORM\Column(nullable: true, enumType: ReferenceStatus::class)]
    private ?ReferenceStatus $referenceStatus = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $profileReviewDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $profileReviewBy = null;
    #[ORM\Column(nullable: true, enumType: ProfileReviewStatus::class)]
    private ?ProfileReviewStatus $profileReviewStatus = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $idCheckDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $idCheckBy = null;
    #[ORM\Column(nullable: true, enumType: IdCheckStatus::class)]
    private ?IdCheckStatus $idCheckStatus = null;

    #[ORM\Column(nullable: true, enumType: DbsCheckStatus::class)]
    private ?DbsCheckStatus $dbsCheckStatus = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $dbsNotes = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $hourlyRateDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $hourlyRateBy = null;
    #[ORM\Column(nullable: true)]
    private ?int $hourlyRatePence = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $hourlyRateNotes = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $unapprovedDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $unapprovedBy = null;
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $unapprovedReason = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $unapprovedNotes = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $generalNoteDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $generalNoteBy = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $generalNotes = null;

    #[ORM\Column(enumType: OnboardingFlag::class)]
    private OnboardingFlag $flag = OnboardingFlag::None;
    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $flagReasons = [];

    /** SEN needs the tutor has experience with. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $senDate = null;
    #[ORM\ManyToOne]
    private ?StaffMember $senBy = null;
    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $senExperience = [];
    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $semhExperience = [];
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $senNotes = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $contactMethods = [];
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nickname = null;

    #[ORM\Column]
    private int $positiveFeedback = 0;
    #[ORM\Column]
    private int $neutralFeedback = 0;
    #[ORM\Column]
    private int $negativeFeedback = 0;

    public function __construct(Tutor $tutor)
    {
        $this->tutor = $tutor;
    }

    /**
     * Copies a legacy tz_tutors_insights row, already decoded by the importer.
     *
     * @param array<string, mixed> $data property name => value
     */
    public static function imported(Tutor $tutor, array $data): self
    {
        $onboarding = new self($tutor);
        foreach ($data as $property => $value) {
            if (!property_exists($onboarding, $property) || \in_array($property, ['id', 'tutor'], true)) {
                throw new \InvalidArgumentException(\sprintf('Unknown onboarding field "%s".', $property));
            }
            $onboarding->{$property} = $value;
        }

        return $onboarding;
    }

    public function getTutor(): Tutor
    {
        return $this->tutor;
    }

    public function getIntroCallDate(): ?\DateTimeImmutable
    {
        return $this->introCallDate;
    }

    public function getIntroCallBy(): ?StaffMember
    {
        return $this->introCallBy;
    }

    public function getIntroCallStatus(): ?IntroCallStatus
    {
        return $this->introCallStatus;
    }

    public function getMockLessonStatus(): ?MockLessonStatus
    {
        return $this->mockLessonStatus;
    }

    public function getReferenceStatus(): ?ReferenceStatus
    {
        return $this->referenceStatus;
    }

    public function getProfileReviewStatus(): ?ProfileReviewStatus
    {
        return $this->profileReviewStatus;
    }

    public function getIdCheckStatus(): ?IdCheckStatus
    {
        return $this->idCheckStatus;
    }

    public function getDbsCheckStatus(): ?DbsCheckStatus
    {
        return $this->dbsCheckStatus;
    }

    public function getFlag(): OnboardingFlag
    {
        return $this->flag;
    }

    public function getPositiveFeedback(): int
    {
        return $this->positiveFeedback;
    }

    public function getNeutralFeedback(): int
    {
        return $this->neutralFeedback;
    }

    public function getNegativeFeedback(): int
    {
        return $this->negativeFeedback;
    }
}

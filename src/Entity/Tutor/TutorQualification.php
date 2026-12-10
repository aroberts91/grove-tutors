<?php

declare(strict_types=1);

namespace App\Entity\Tutor;

use App\Entity\Lookup\Subject;
use App\Enum\Tutor\QualificationStage;
use Doctrine\ORM\Mapping as ORM;

/**
 * A school qualification grade the tutor holds (e.g. A-Level Maths: A*).
 */
#[ORM\Entity]
class TutorQualification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    #[ORM\ManyToOne(inversedBy: 'qualifications')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private readonly Tutor $tutor;

    public function __construct(
        Tutor $tutor,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Subject $subject,
        #[ORM\Column(length: 255)]
        private string $grade,
        #[ORM\Column(enumType: QualificationStage::class)]
        private QualificationStage $stage,
    ) {
        $this->tutor = $tutor;
        $tutor->addQualification($this);
    }

    public function getTutor(): Tutor
    {
        return $this->tutor;
    }

    public function getSubject(): Subject
    {
        return $this->subject;
    }

    public function getGrade(): string
    {
        return $this->grade;
    }

    public function getStage(): QualificationStage
    {
        return $this->stage;
    }
}

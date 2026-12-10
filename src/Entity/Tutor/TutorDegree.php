<?php

declare(strict_types=1);

namespace App\Entity\Tutor;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class TutorDegree
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    #[ORM\ManyToOne(inversedBy: 'degrees')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private readonly Tutor $tutor;

    public function __construct(
        Tutor $tutor,
        #[ORM\Column(length: 500)]
        private string $title,
        #[ORM\Column(length: 500)]
        private string $university,
        #[ORM\Column(nullable: true)]
        private ?int $startYear,
        #[ORM\Column(nullable: true)]
        private ?int $finishYear,
    ) {
        $this->tutor = $tutor;
        $tutor->addDegree($this);
    }

    public function getTutor(): Tutor
    {
        return $this->tutor;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getUniversity(): string
    {
        return $this->university;
    }

    public function getStartYear(): ?int
    {
        return $this->startYear;
    }

    public function getFinishYear(): ?int
    {
        return $this->finishYear;
    }
}

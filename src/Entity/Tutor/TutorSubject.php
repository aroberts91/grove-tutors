<?php

declare(strict_types=1);

namespace App\Entity\Tutor;

use App\Entity\Lookup\Instrument;
use App\Entity\Lookup\Level;
use App\Entity\Lookup\Subject;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * A subject or a musical instrument a tutor teaches, at one or more levels.
 */
#[ORM\Entity]
class TutorSubject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    #[ORM\ManyToOne(inversedBy: 'subjects')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private readonly Tutor $tutor;

    #[ORM\ManyToOne]
    private ?Subject $subject;

    #[ORM\ManyToOne]
    private ?Instrument $instrument;

    /** @var Collection<int, Level> */
    #[ORM\ManyToMany(targetEntity: Level::class)]
    #[ORM\JoinTable(name: 'tutor_subject_level')]
    private Collection $levels;

    /**
     * @param list<Level> $levels
     */
    public function __construct(Tutor $tutor, ?Subject $subject, ?Instrument $instrument, array $levels)
    {
        if ((null === $subject) === (null === $instrument)) {
            throw new \InvalidArgumentException('A tutor subject is either a subject or an instrument.');
        }
        $this->tutor      = $tutor;
        $this->subject    = $subject;
        $this->instrument = $instrument;
        $this->levels     = new ArrayCollection($levels);
        $tutor->addSubject($this);
    }

    public function getTutor(): Tutor
    {
        return $this->tutor;
    }

    public function getSubject(): ?Subject
    {
        return $this->subject;
    }

    public function getInstrument(): ?Instrument
    {
        return $this->instrument;
    }

    /**
     * @return list<Level> in display order
     */
    public function getLevels(): array
    {
        $levels = array_values($this->levels->toArray());
        usort($levels, static fn (Level $a, Level $b): int => $a->getPosition() <=> $b->getPosition());

        return $levels;
    }
}

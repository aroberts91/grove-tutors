<?php

declare(strict_types=1);

namespace App\Entity\Lookup;

use Doctrine\ORM\Mapping as ORM;

/**
 * Education level (GCSE, A-Level, ...), ordered for display. Retired levels stay attached to history only (D18).
 */
#[ORM\Entity]
class Level
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    #[ORM\Column(unique: true, nullable: true)]
    private readonly ?int $legacyId;

    #[ORM\Column(length: 255, unique: true)]
    private string $name;

    #[ORM\Column]
    private int $position;

    #[ORM\Column]
    private bool $retired;

    public function __construct(string $name, int $position, bool $retired = false, ?int $legacyId = null)
    {
        $this->name     = $name;
        $this->position = $position;
        $this->retired  = $retired;
        $this->legacyId = $legacyId;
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

    public function getPosition(): int
    {
        return $this->position;
    }

    public function isRetired(): bool
    {
        return $this->retired;
    }
}

<?php

declare(strict_types=1);

namespace App\Entity\Lookup;

use Doctrine\ORM\Mapping as ORM;

/**
 * Musical instrument. Retired instruments stay attached to history but cannot be chosen for new records (D18).
 */
#[ORM\Entity]
class Instrument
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
    private bool $retired;

    public function __construct(string $name, bool $retired = false, ?int $legacyId = null)
    {
        $this->name     = $name;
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

    public function isRetired(): bool
    {
        return $this->retired;
    }
}

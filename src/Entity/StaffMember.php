<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A member of Grove Tutors staff (consultant or admin). Former staff stay as records without a login so that history
 * (who made a call, who handled an arrangement) keeps pointing at a person.
 */
#[ORM\Entity]
class StaffMember
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    #[ORM\Column(length: 255, unique: true)]
    private string $name;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $user;

    /**
     * Every Joomla account that belonged to this person (e.g. a consultant account and a Joomla-admin account), so
     * legacy references by user id resolve to the person (D18).
     *
     * @var list<int>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $legacyUserIds;

    /**
     * @param list<int> $legacyUserIds
     */
    public function __construct(string $name, ?User $user = null, array $legacyUserIds = [])
    {
        $this->name          = $name;
        $this->user          = $user;
        $this->legacyUserIds = $legacyUserIds;
    }

    /** Null until the entity is first flushed. */
    public function getId(): ?int
    {
        return $this->id ?? null;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @return list<int>
     */
    public function getLegacyUserIds(): array
    {
        return $this->legacyUserIds;
    }

    public function addLegacyUserId(int $legacyUserId): void
    {
        if (!\in_array($legacyUserId, $this->legacyUserIds, true)) {
            $this->legacyUserIds[] = $legacyUserId;
            sort($this->legacyUserIds);
        }
    }
}

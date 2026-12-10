<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A person who can (or once could) log in: staff and tutors. Tutors kept for history without a working login have no
 * email and no password.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const string ROLE_TUTOR      = 'ROLE_TUTOR';
    public const string ROLE_ASSISTANT  = 'ROLE_ASSISTANT';
    public const string ROLE_CONSULTANT = 'ROLE_CONSULTANT';
    public const string ROLE_ADMIN      = 'ROLE_ADMIN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private readonly int $id;

    /** Joomla user id (quc7o_users.id); never set for new users (D18). */
    #[ORM\Column(unique: true, nullable: true)]
    private readonly ?int $legacyId;

    #[ORM\Column(length: 180, unique: true, nullable: true)]
    private ?string $email;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(nullable: true)]
    private ?string $password = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $roles;

    #[ORM\Column]
    private bool $blocked = false;

    #[ORM\Column(nullable: true)]
    private readonly ?\DateTimeImmutable $registeredAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    /**
     * @param list<string> $roles
     */
    private function __construct(?string $email, string $name, array $roles, ?int $legacyId, ?\DateTimeImmutable $registeredAt)
    {
        $this->email        = null === $email ? null : mb_strtolower(trim($email));
        $this->name         = $name;
        $this->roles        = $roles;
        $this->legacyId     = $legacyId;
        $this->registeredAt = $registeredAt;
    }

    /**
     * @param list<string> $roles
     */
    public static function create(string $email, string $name, array $roles): self
    {
        return new self($email, $name, $roles, null, new \DateTimeImmutable());
    }

    /**
     * @param list<string> $roles
     */
    public static function imported(
        int $legacyId,
        ?string $email,
        string $name,
        ?string $passwordHash,
        array $roles,
        bool $blocked,
        ?\DateTimeImmutable $registeredAt,
        ?\DateTimeImmutable $lastLoginAt,
    ): self {
        $user              = new self($email, $name, $roles, $legacyId, $registeredAt);
        $user->password    = $passwordHash;
        $user->blocked     = $blocked;
        $user->lastLoginAt = $lastLoginAt;

        return $user;
    }

    /**
     * A record kept for history only: no email, no password, cannot log in.
     *
     * @param list<string> $roles
     */
    public static function withoutLogin(?int $legacyId, string $name, array $roles): self
    {
        $user          = new self(null, $name, $roles, $legacyId, null);
        $user->blocked = true;

        return $user;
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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isBlocked(): bool
    {
        return $this->blocked;
    }

    public function canLogIn(): bool
    {
        return null !== $this->email && null !== $this->password && !$this->blocked;
    }

    public function getRegisteredAt(): ?\DateTimeImmutable
    {
        return $this->registeredAt;
    }

    public function getLastLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function getUserIdentifier(): string
    {
        if (null === $this->email || '' === $this->email) {
            throw new \LogicException(\sprintf('User %d has no login.', $this->id ?? 0));
        }

        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    /**
     * Roles granted to staff accounts, without the tutor role.
     *
     * @return list<string>
     */
    public function getStaffRoles(): array
    {
        return array_values(array_diff($this->roles, [self::ROLE_TUTOR]));
    }

    public function grantRole(string $role): void
    {
        if (!\in_array($role, $this->roles, true)) {
            $this->roles[] = $role;
        }
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }
}

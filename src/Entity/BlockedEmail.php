<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Email address whose tutor requests are silently ignored (spam block-list).
 */
#[ORM\Entity]
readonly class BlockedEmail
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(length: 255, unique: true)]
    private string $email;

    public function __construct(string $email)
    {
        $this->email = mb_strtolower(trim($email));
    }

    public function getEmail(): string
    {
        return $this->email;
    }
}

<?php

declare(strict_types=1);

namespace App\Entity\Embeddable;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
final readonly class Address
{
    public function __construct(
        #[ORM\Column(length: 255, nullable: true)]
        private ?string $line1 = null,
        #[ORM\Column(length: 255, nullable: true)]
        private ?string $line2 = null,
        #[ORM\Column(length: 255, nullable: true)]
        private ?string $line3 = null,
        #[ORM\Column(length: 100, nullable: true)]
        private ?string $town = null,
        #[ORM\Column(length: 100, nullable: true)]
        private ?string $county = null,
        #[ORM\Column(length: 20, nullable: true)]
        private ?string $postcode = null,
    ) {
    }

    public function getLine1(): ?string
    {
        return $this->line1;
    }

    public function getLine2(): ?string
    {
        return $this->line2;
    }

    public function getLine3(): ?string
    {
        return $this->line3;
    }

    public function getTown(): ?string
    {
        return $this->town;
    }

    public function getCounty(): ?string
    {
        return $this->county;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }
}

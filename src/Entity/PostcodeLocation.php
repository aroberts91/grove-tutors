<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Geocoding cache for postcodes, used for distance matching between tutors and students.
 */
#[ORM\Entity]
readonly class PostcodeLocation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    public function __construct(
        #[ORM\Column(length: 20, unique: true)]
        private string $postcode,
        #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 8)]
        private string $latitude,
        #[ORM\Column(type: Types::DECIMAL, precision: 11, scale: 8)]
        private string $longitude,
    ) {
    }

    public function getPostcode(): string
    {
        return $this->postcode;
    }

    public function getLatitude(): string
    {
        return $this->latitude;
    }

    public function getLongitude(): string
    {
        return $this->longitude;
    }
}

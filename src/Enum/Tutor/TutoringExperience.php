<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

/**
 * Students tutored, as offered on the profile form. Drives the tutor band for non-teachers.
 */
enum TutoringExperience: string
{
    case None            = 'none';
    case OneToFive       = '1_5';
    case FiveToTen       = '5_10';
    case TenToTwentyFive = '10_25';
    case TwentyFivePlus  = '25_plus';

    public function label(): string
    {
        return match ($this) {
            self::None            => '0 Students',
            self::OneToFive       => '1 – 5 Students',
            self::FiveToTen       => '5 - 10 Students',
            self::TenToTwentyFive => '10 - 25 Students',
            self::TwentyFivePlus  => '25+ Students',
        };
    }
}

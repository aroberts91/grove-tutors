<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

/**
 * Years of school teaching, as offered on the profile form. Drives the tutor band for qualified teachers.
 */
enum TeachingExperience: string
{
    case UpToFive     = '0_5';
    case FiveToTen    = '5_10';
    case TenToFifteen = '10_15';
    case FifteenPlus  = '15_plus';

    public function label(): string
    {
        return match ($this) {
            self::UpToFive     => '0-5 Years',
            self::FiveToTen    => '5-10 Years',
            self::TenToFifteen => '10-15 Years',
            self::FifteenPlus  => '15+ Years',
        };
    }
}

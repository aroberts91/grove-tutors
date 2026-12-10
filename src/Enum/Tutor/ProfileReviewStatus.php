<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum ProfileReviewStatus: string
{
    case CvRequested  = 'cv_requested';
    case Successful   = 'successful';
    case Unsuccessful = 'unsuccessful';

    public function label(): string
    {
        return match ($this) {
            self::CvRequested  => '1) CV Requested',
            self::Successful   => '2) Successful',
            self::Unsuccessful => '3) Unsuccessful',
        };
    }
}

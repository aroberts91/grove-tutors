<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum TutorStatus: string
{
    case Registered    = 'registered';
    case PendingReview = 'pending_review';
    case Approved      = 'approved';
    case Unapproved    = 'unapproved';

    public function label(): string
    {
        return match ($this) {
            self::Registered    => 'Registered',
            self::PendingReview => 'Pending Review',
            self::Approved      => 'Approved',
            self::Unapproved    => 'Unapproved',
        };
    }
}

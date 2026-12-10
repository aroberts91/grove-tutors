<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum OnboardingFlag: string
{
    case None   = 'none';
    case Orange = 'orange';
    case Red    = 'red';
}

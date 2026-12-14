<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Colour flag staff put on a tutor or client record to warn colleagues.
 */
enum Flag: string
{
    case None   = 'none';
    case Orange = 'orange';
    case Red    = 'red';
}

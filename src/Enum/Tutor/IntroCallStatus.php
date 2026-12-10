<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum IntroCallStatus: string
{
    case Invited1     = 'invited_1';
    case Invited2     = 'invited_2';
    case Invited3     = 'invited_3';
    case Successful   = 'successful';
    case Unsuccessful = 'unsuccessful';
    // Retired: only on records from before the current status list.
    case CallMadeVoicemailLeft   = 'call_made_voicemail_left';
    case CallMadeNoVoicemailLeft = 'call_made_no_voicemail_left';
    case NoResponse              = 'no_response';
    case Rescheduled             = 'rescheduled';

    public function isRetired(): bool
    {
        return \in_array($this, [self::CallMadeVoicemailLeft, self::CallMadeNoVoicemailLeft, self::NoResponse, self::Rescheduled], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Invited1                => 'Invited (1)',
            self::Invited2                => 'Invited (2)',
            self::Invited3                => 'Invited (3)',
            self::Successful              => 'Successful',
            self::Unsuccessful            => 'Unsuccessful',
            self::CallMadeVoicemailLeft   => 'Call Made / Voicemail Left',
            self::CallMadeNoVoicemailLeft => 'Call Made / No Voicemail Left',
            self::NoResponse              => 'No Response',
            self::Rescheduled             => 'Call Rescheduled',
        };
    }
}

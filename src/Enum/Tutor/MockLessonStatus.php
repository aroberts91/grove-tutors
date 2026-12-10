<?php

declare(strict_types=1);

namespace App\Enum\Tutor;

enum MockLessonStatus: string
{
    case Passed          = 'passed';
    case Failed          = 'failed';
    case NoShow          = 'no_show';
    case FirstScheduled  = 'first_scheduled';
    case SecondScheduled = 'second_scheduled';
    // Retired: only on records from before the current status list.
    case FirstToBeScheduled  = 'first_to_be_scheduled';
    case SecondToBeScheduled = 'second_to_be_scheduled';
    case ToBeScheduledFuture = 'to_be_scheduled_future';
    case Scheduled           = 'scheduled';

    public function isRetired(): bool
    {
        return \in_array($this, [self::FirstToBeScheduled, self::SecondToBeScheduled, self::ToBeScheduledFuture, self::Scheduled], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Passed              => 'Passed',
            self::Failed              => 'Failed',
            self::NoShow              => 'No Show',
            self::FirstScheduled      => 'First - Scheduled',
            self::SecondScheduled     => 'Second - Scheduled',
            self::FirstToBeScheduled  => 'First - To Be Scheduled',
            self::SecondToBeScheduled => 'Second - To Be Scheduled',
            self::ToBeScheduledFuture => 'To Be Scheduled (Future)',
            self::Scheduled           => 'Scheduled',
        };
    }
}

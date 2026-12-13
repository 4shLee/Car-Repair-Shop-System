<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Confirmed => 'Confirmed',
            self::CheckedIn => 'Checked In',
            self::NoShow => 'No Show',
            self::Cancelled => 'Cancelled',
        };
    }

    public function blocksBay(): bool
    {
        return in_array($this, [self::Scheduled, self::Confirmed], true);
    }
}

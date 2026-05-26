<?php

namespace App\Enums;

enum ReminderType: string
{
    case Upcoming3d = 'upcoming_3d';
    case Upcoming7d = 'upcoming_7d';
    case Upcoming15d = 'upcoming_15d';
    case Overdue = 'overdue';
    case ExpiringPolicy = 'expiring_policy';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming3d => 'Due in 3 days',
            self::Upcoming7d => 'Due in 7 days',
            self::Upcoming15d => 'Due in 15 days',
            self::Overdue => 'Overdue',
            self::ExpiringPolicy => 'Policy expiring soon',
        };
    }

    /**
     * Days before due_date to fire this reminder. Negative = after due date.
     */
    public function daysOffset(): int
    {
        return match ($this) {
            self::Upcoming3d => 3,
            self::Upcoming7d => 7,
            self::Upcoming15d => 15,
            self::Overdue => -1,
            self::ExpiringPolicy => 30,
        };
    }
}

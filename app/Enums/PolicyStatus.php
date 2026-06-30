<?php

namespace App\Enums;

enum PolicyStatus: string
{
    case PendingReview = 'pending_review';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Renewed = 'renewed';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Pendiente de revisión',
            self::Active => 'Activa',
            self::Expired => 'Vencida',
            self::Cancelled => 'Cancelada',
            self::Renewed => 'Renovada',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PendingReview => 'bg-warning text-dark',
            self::Active => 'bg-success',
            self::Expired => 'bg-secondary',
            self::Cancelled => 'bg-danger',
            self::Renewed => 'bg-info',
        };
    }
}

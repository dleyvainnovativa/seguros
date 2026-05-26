<?php

namespace App\Enums;

enum ExtractionStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Done = 'done';
    case NeedsReview = 'needs_review';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Processing => 'Procesando',
            self::Done => 'Listo',
            self::NeedsReview => 'Pendiente Revisión',
            self::Failed => 'Fallido',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-secondary',
            self::Processing => 'bg-info',
            self::Done => 'bg-success',
            self::NeedsReview => 'bg-warning text-dark',
            self::Failed => 'bg-danger',
        };
    }
}

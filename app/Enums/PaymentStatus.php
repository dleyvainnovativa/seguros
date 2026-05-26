<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Partial = 'partial';
    case Overdue = 'overdue';
    case Waived = 'waived';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Paid => 'Pagado',
            self::Partial => 'Parcial',
            self::Overdue => 'Vencido',
            self::Waived => 'Condonado',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-secondary',
            self::Paid => 'bg-success',
            self::Partial => 'bg-warning text-dark',
            self::Overdue => 'bg-danger',
            self::Waived => 'bg-light text-dark',
        };
    }
}

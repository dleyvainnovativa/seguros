<?php

namespace App\Enums;

enum PaymentPeriod: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Semiannual = 'semiannual';
    case Annual = 'annual';
    case Single = 'single';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Mensual',
            self::Quarterly => 'Trimestral',
            self::Semiannual => 'Semestral',
            self::Annual => 'Anual',
            self::Single => 'Pago Único',
        };
    }

    /**
     * Number of installments for a 1-year policy.
     */
    public function installmentsPerYear(): int
    {
        return match ($this) {
            self::Monthly => 12,
            self::Quarterly => 4,
            self::Semiannual => 2,
            self::Annual => 1,
            self::Single => 1,
        };
    }

    /**
     * Months between installments.
     */
    public function monthsBetween(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Semiannual => 6,
            self::Annual => 12,
            self::Single => 0,
        };
    }
}

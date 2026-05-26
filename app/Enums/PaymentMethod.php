<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';
    case Card = 'card';
    case Check = 'check';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Transfer => 'Transferencia Bancaria',
            self::Card => 'Tarjeta',
            self::Check => 'Cheque',
            self::Other => 'Otro',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'fa-money-bill',
            self::Transfer => 'fa-building-columns',
            self::Card => 'fa-credit-card',
            self::Check => 'fa-money-check',
            self::Other => 'fa-circle-question',
        };
    }
}

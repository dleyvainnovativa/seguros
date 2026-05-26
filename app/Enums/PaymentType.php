<?php

namespace App\Enums;

enum PaymentType: string
{
    case Manual = 'manual';
    case Domiciliado = 'domiciliado';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Domiciliado => 'Domiciliado',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Manual => 'El agente cobra y registra cada pago',
            self::Domiciliado => 'La aseguradora cobra automáticamente',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Manual => 'fa-hand-holding-dollar',
            self::Domiciliado => 'fa-arrows-rotate',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Manual => 'bg-secondary',
            self::Domiciliado => 'bg-info',
        };
    }
}

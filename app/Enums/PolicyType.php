<?php

namespace App\Enums;

enum PolicyType: string
{
    case Auto = 'auto';
    case Life = 'life';
    case Home = 'home';
    case Health = 'health';
    case Business = 'business';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Carro',
            self::Life => 'Vida',
            self::Home => 'Casa',
            self::Health => 'Salud',
            self::Business => 'Negocio',
            self::Other => 'Otros',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Auto => 'fa-car',
            self::Life => 'fa-heart-pulse',
            self::Home => 'fa-house',
            self::Health => 'fa-stethoscope',
            self::Business => 'fa-briefcase',
            self::Other => 'fa-file-shield',
        };
    }
}

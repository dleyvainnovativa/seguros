<?php

namespace App\Enums;

enum PolicyItemType: string
{
    case Vehicle = 'vehicle';
    case Property = 'property';
    case Beneficiary = 'beneficiary';
    case Coverage = 'coverage';
    case Concept = 'concept';

    public function label(): string
    {
        return match ($this) {
            self::Vehicle => 'Vehículo',
            self::Property => 'Inmueble',
            self::Beneficiary => 'Beneficiario',
            self::Coverage => 'Covertura',
            self::Concept => 'Concepto',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Vehicle => 'fa-car',
            self::Property => 'fa-house',
            self::Beneficiary => 'fa-user',
            self::Coverage => 'fa-shield-halved',
            self::Concept => 'fa-list',
        };
    }
}

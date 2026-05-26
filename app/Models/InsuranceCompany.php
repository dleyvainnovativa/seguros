<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $short_name
 * @property bool $active
 */
class InsuranceCompany extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'short_name',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}

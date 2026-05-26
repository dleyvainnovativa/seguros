<?php

namespace App\Models;

use App\Enums\PolicyItemType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $policy_id
 * @property PolicyItemType $item_type
 * @property string $description
 * @property float|null $insured_amount
 * @property array|null $details
 * @property int $sort_order
 */
class PolicyItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'policy_id',
        'item_type',
        'description',
        'insured_amount',
        'details',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'insured_amount' => 'decimal:2',
            'details' => 'array',
            'item_type' => PolicyItemType::class,
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    // ------------------------------------------------------------------
    // Typed accessors for common details fields
    // ------------------------------------------------------------------

    public function detail(string $key, mixed $default = null): mixed
    {
        return data_get($this->details, $key, $default);
    }

    public function isVehicle(): bool
    {
        return $this->item_type === PolicyItemType::Vehicle;
    }
}

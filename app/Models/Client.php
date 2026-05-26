<?php

namespace App\Models;

use App\Enums\ClientType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $agent_id
 * @property ClientType $client_type
 * @property string $full_name
 * @property string|null $tax_id
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $phone_alt
 * @property \Carbon\Carbon|null $birth_date
 * @property string|null $address_line
 * @property string|null $city
 * @property string|null $state
 * @property string|null $postal_code
 * @property string|null $notes
 */
class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'agent_id',
        'client_type',
        'full_name',
        'tax_id',
        'tax_id_complete',
        'email',
        'phone',
        'phone_alt',
        'birth_date',
        'address_line',
        'city',
        'state',
        'postal_code',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'client_type' => ClientType::class,
            'tax_id_complete' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------
    // Relationships
    // ------------------------------------------------------------------

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }

    // ------------------------------------------------------------------
    // Scopes
    // ------------------------------------------------------------------

    /**
     * Find a client by RFC within an agent's portfolio.
     * The matching key for extraction-driven client creation.
     */
    public function scopeMatchingTaxId(Builder $query, int $agentId, ?string $taxId): Builder
    {
        return $query
            ->where('agent_id', $agentId)
            ->where('tax_id', $taxId);
    }

    public function scopeForAgent(Builder $query, int $agentId): Builder
    {
        return $query->where('agent_id', $agentId);
    }

    /**
     * Clients with partial RFCs that the agent needs to complete.
     */
    public function scopeNeedsRfcCompletion(Builder $query): Builder
    {
        return $query
            ->whereNotNull('tax_id')
            ->where('tax_id_complete', false);
    }
}

<?php

namespace App\Models;

use App\Enums\ExtractionStatus;
use App\Enums\PaymentPeriod;
use App\Enums\PaymentType;
use App\Enums\PolicyStatus;
use App\Enums\PolicyType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $client_id
 * @property int $insurance_company_id
 * @property int $agent_id
 * @property string $policy_number
 * @property PolicyType $policy_type
 * @property PolicyStatus $status
 * @property \Carbon\Carbon $start_date
 * @property \Carbon\Carbon $end_date
 * @property float $net_premium
 * @property float $total_premium
 * @property string $currency
 * @property PaymentPeriod $payment_period
 * @property float|null $installment_amount
 * @property float|null $first_payment_amount
 * @property float|null $subsequent_payment_amount
 * @property int|null $installments_total
 * @property ExtractionStatus $extraction_status
 * @property array|null $extraction_raw
 * @property string|null $source_filename
 * @property string|null $notes
 * @property int $created_by
 */
class Policy extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'policies';

    protected $fillable = [
        'client_id',
        'insurance_company_id',
        'agent_id',
        'policy_number',
        'policy_type',
        'status',
        'start_date',
        'end_date',
        'net_premium',
        'total_premium',
        'currency',
        'payment_period',
        'tipo_pago',
        'installment_amount',
        'first_payment_amount',
        'subsequent_payment_amount',
        'installments_total',
        'extraction_status',
        'extraction_raw',
        'source_filename',
        'notes',
        'created_by',
        'renews_from_policy_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'net_premium' => 'decimal:2',
            'total_premium' => 'decimal:2',
            'installment_amount' => 'decimal:2',
            'first_payment_amount' => 'decimal:2',
            'subsequent_payment_amount' => 'decimal:2',
            'extraction_raw' => 'array',
            'policy_type' => PolicyType::class,
            'status' => PolicyStatus::class,
            'payment_period' => PaymentPeriod::class,
            'tipo_pago' => PaymentType::class,
            'extraction_status' => ExtractionStatus::class,
        ];
    }

    // ------------------------------------------------------------------
    // Relationships
    // ------------------------------------------------------------------

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function insuranceCompany(): BelongsTo
    {
        return $this->belongsTo(InsuranceCompany::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The previous term this policy renewed from (null for an original term).
     */
    public function renewsFrom(): BelongsTo
    {
        return $this->belongsTo(Policy::class, 'renews_from_policy_id');
    }

    /**
     * The next term that renewed FROM this policy (null if this is the latest).
     * It's a hasOne because a given term is renewed at most once.
     */
    public function renewedBy(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Policy::class, 'renews_from_policy_id');
    }

    /**
     * Whether this policy has been superseded by a renewal.
     */
    public function isRenewed(): bool
    {
        return $this->renewedBy()->exists();
    }

    public function items(): HasMany
    {
        return $this->hasMany(PolicyItem::class)->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('installment_number');
    }

    /**
     * The single soonest unpaid (or partial) payment for this policy.
     * Drives the dashboard's urgency calculation.
     */
    public function nextPayment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Payment::class)
            ->whereIn('status', [
                \App\Enums\PaymentStatus::Pending->value,
                \App\Enums\PaymentStatus::Partial->value,
                \App\Enums\PaymentStatus::Overdue->value,
            ])
            ->orderBy('due_date');
    }

    // ------------------------------------------------------------------
    // Scopes
    // ------------------------------------------------------------------

    public function scopeForAgent(Builder $query, int $agentId): Builder
    {
        return $query->where('agent_id', $agentId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', PolicyStatus::Active->value);
    }

    public function scopeExpiringWithin(Builder $query, int $days): Builder
    {
        return $query
            ->where('status', PolicyStatus::Active->value)
            ->whereBetween('end_date', [now()->toDateString(), now()->addDays($days)->toDateString()]);
    }

    public function scopeNeedsReview(Builder $query): Builder
    {
        return $query->where('extraction_status', ExtractionStatus::NeedsReview->value);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    public function isExpired(): bool
    {
        return $this->end_date->isPast();
    }

    public function isDomiciliado(): bool
    {
        return $this->tipo_pago === PaymentType::Domiciliado;
    }

    public function daysUntilExpiry(): int
    {
        return (int) now()->diffInDays($this->end_date, false);
    }
}

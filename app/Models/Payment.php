<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $policy_id
 * @property int $installment_number
 * @property \Carbon\Carbon $due_date
 * @property float $amount_due
 * @property float $amount_paid
 * @property PaymentStatus $status
 * @property \Carbon\Carbon|null $paid_at
 * @property PaymentMethod|null $payment_method
 * @property string|null $reference
 * @property string|null $notes
 * @property int|null $recorded_by
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'policy_id',
        'installment_number',
        'due_date',
        'amount_due',
        'amount_paid',
        'status',
        'paid_at',
        'payment_method',
        'reference',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'amount_due' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
        ];
    }

    // ------------------------------------------------------------------
    // Relationships
    // ------------------------------------------------------------------

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    // ------------------------------------------------------------------
    // Scopes
    // ------------------------------------------------------------------

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Pending->value);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Partial->value])
            ->whereDate('due_date', '<', now()->toDateString());
    }

    public function scopeDueWithin(Builder $query, int $days): Builder
    {
        return $query
            ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Partial->value])
            ->whereBetween('due_date', [now()->toDateString(), now()->addDays($days)->toDateString()]);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    public function remainingAmount(): float
    {
        return max(0, (float) $this->amount_due - (float) $this->amount_paid);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [PaymentStatus::Pending, PaymentStatus::Partial], true)
            && $this->due_date->isPast();
    }
}

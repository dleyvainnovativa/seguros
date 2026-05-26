<?php

namespace App\Models;

use App\Enums\ReminderChannel;
use App\Enums\ReminderStatus;
use App\Enums\ReminderType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $payment_id
 * @property int $agent_id
 * @property ReminderType $reminder_type
 * @property ReminderChannel $channel
 * @property \Carbon\Carbon $scheduled_for
 * @property \Carbon\Carbon|null $sent_at
 * @property ReminderStatus $status
 * @property string|null $error_message
 */
class Reminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id',
        'agent_id',
        'reminder_type',
        'channel',
        'scheduled_for',
        'sent_at',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'sent_at' => 'datetime',
            'reminder_type' => ReminderType::class,
            'channel' => ReminderChannel::class,
            'status' => ReminderStatus::class,
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function scopeDueToSend(Builder $query): Builder
    {
        return $query
            ->where('status', ReminderStatus::Scheduled->value)
            ->where('scheduled_for', '<=', now());
    }
}

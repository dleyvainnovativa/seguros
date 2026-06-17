<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Policy;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the payment schedule for an existing policy after the agent
 * edits something that affects it (total_premium, payment_period,
 * installments_total, dates, first/subsequent payment amounts).
 *
 * Rule: NEVER touch payments that have any money paid against them
 * (amount_paid > 0). Those are accounting history. Only pending rows
 * with zero paid are deleted and regenerated.
 *
 * The freshly generated rows that collide with a protected installment
 * number are skipped, and the remaining total is distributed across the
 * new pending rows.
 */
class PaymentScheduleRebuilder
{
    public function __construct(
        private readonly PaymentScheduleGenerator $generator,
    ) {}

    /**
     * @return int  Number of pending payments rewritten.
     */
    public function rebuild(Policy $policy): int
    {
        return DB::transaction(function () use ($policy) {
            $policy->load('payments');

            // What's already collected — accounting history we never touch.
            $alreadyCollected = (float) $policy->payments
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            $protectedInstallments = $policy->payments
                ->where('amount_paid', '>', 0)
                ->pluck('installment_number')
                ->all();

            // Wipe everything with zero paid.
            $policy->payments()
                ->where('amount_paid', 0)
                ->whereNotIn('installment_number', $protectedInstallments)
                ->delete();

            // Fresh schedule from current policy attributes.
            $proposed = collect($this->generator->generate($policy))
                ->reject(fn($row) => in_array($row['installment_number'], $protectedInstallments, true))
                ->values();

            if ($proposed->isEmpty()) {
                return 0;
            }

            // Redistribute the remaining (uncollected) total across new rows
            // so the schedule still sums to total_premium. The generator
            // already handles first/subsequent split; here we only correct
            // the grand total for money already taken in.
            $remainingTotal = max(0, (float) $policy->total_premium - $alreadyCollected);
            $proposedSum = $proposed->sum('amount_due');

            // If protected payments exist, scale the new rows so the whole
            // schedule (protected + new) still lands on total_premium.
            if ($proposedSum > 0 && abs($proposedSum - $remainingTotal) > 0.01) {
                $accumulated = 0.0;
                $count = $proposed->count();
                $proposed = $proposed->map(function ($row, $i) use ($proposedSum, $remainingTotal, $count, &$accumulated) {
                    $isLast = ($i === $count - 1);
                    $scaled = $isLast
                        ? round($remainingTotal - $accumulated, 2)
                        : round($row['amount_due'] * $remainingTotal / $proposedSum, 2);
                    $accumulated += $scaled;
                    $row['amount_due'] = $scaled;
                    return $row;
                });
            }

            $policy->payments()->createMany($proposed->all());

            return $proposed->count();
        });
    }
}

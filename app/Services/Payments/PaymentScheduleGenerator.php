<?php

namespace App\Services\Payments;

use App\Enums\PaymentPeriod;
use App\Enums\PaymentStatus;
use App\Models\Policy;
use Carbon\CarbonImmutable;

/**
 * Generates the payment installment rows for a freshly-created policy.
 *
 * Doesn't write to the DB on its own — returns an array of attribute
 * arrays that the caller passes to $policy->payments()->createMany().
 * This keeps the logic pure and testable.
 */
class PaymentScheduleGenerator
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function generate(Policy $policy): array
    {
        $count = $policy->installments_total
            ?? $this->inferInstallmentCount($policy);

        if ($count < 1) {
            return [];
        }

        $startDate = CarbonImmutable::parse($policy->start_date);
        $monthsBetween = $policy->payment_period->monthsBetween();

        // Detect the unequal-schedule case: a distinct "Pago Inicial" with
        // smaller "Pagos Subsecuentes". Both must be present and the policy
        // must have more than one installment.
        $first = $policy->first_payment_amount !== null
            ? (float) $policy->first_payment_amount
            : null;
        $subsequent = $policy->subsequent_payment_amount !== null
            ? (float) $policy->subsequent_payment_amount
            : null;

        $hasUnequalSchedule = $count > 1 && $first !== null && $subsequent !== null;

        // Equal-installment amount (used when the schedule is uniform).
        $equalAmount = $policy->installment_amount !== null
            ? (float) $policy->installment_amount
            : round((float) $policy->total_premium / $count, 2);

        $payments = [];
        $accumulated = 0.0;

        for ($i = 1; $i <= $count; $i++) {
            $isLast = ($i === $count);

            if ($hasUnequalSchedule) {
                // First installment uses the larger "Pago Inicial"; the rest
                // use the "Pagos Subsecuentes" amount. The last one absorbs
                // rounding so the schedule sums to total_premium exactly.
                if ($i === 1) {
                    $amount = $first;
                } elseif ($isLast) {
                    $amount = round((float) $policy->total_premium - $accumulated, 2);
                } else {
                    $amount = $subsequent;
                }
            } else {
                // Uniform schedule: last installment absorbs the remainder.
                $amount = $isLast
                    ? round((float) $policy->total_premium - $accumulated, 2)
                    : $equalAmount;
            }

            $accumulated += $amount;

            $dueDate = $monthsBetween > 0
                ? $startDate->addMonths(($i - 1) * $monthsBetween)
                : $startDate;

            $payments[] = [
                'installment_number' => $i,
                'due_date'           => $dueDate->toDateString(),
                'amount_due'         => $amount,
                'amount_paid'        => 0,
                'status'             => PaymentStatus::Pending->value,
            ];
        }

        return $payments;
    }

    /**
     * Fallback when installments_total wasn't provided by the AI:
     * derive from payment_period + policy term.
     */
    private function inferInstallmentCount(Policy $policy): int
    {
        if ($policy->payment_period === PaymentPeriod::Single) {
            return 1;
        }

        $months = CarbonImmutable::parse($policy->start_date)
            ->diffInMonths(CarbonImmutable::parse($policy->end_date));

        $monthsBetween = $policy->payment_period->monthsBetween();
        if ($monthsBetween <= 0) {
            return 1;
        }

        return max(1, (int) round($months / $monthsBetween));
    }
}

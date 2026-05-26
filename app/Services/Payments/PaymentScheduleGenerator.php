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

        $amountPerInstallment = $policy->installment_amount
            ?? round((float) $policy->total_premium / $count, 2);

        $startDate = CarbonImmutable::parse($policy->start_date);
        $monthsBetween = $policy->payment_period->monthsBetween();

        $payments = [];
        $accumulated = 0.0;

        for ($i = 1; $i <= $count; $i++) {
            // Last installment absorbs rounding remainder so the total
            // always matches the policy's total_premium exactly.
            $isLast = ($i === $count);
            $amount = $isLast
                ? round((float) $policy->total_premium - $accumulated, 2)
                : $amountPerInstallment;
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

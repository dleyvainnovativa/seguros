<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Policy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentsController extends Controller
{
    /**
     * POST /api/polizas/{policy}/pagos/{payment}/confirmar
     *
     * Mark a payment as paid (or partially paid).
     * Computes the new status from amount_paid vs amount_due.
     */
    public function confirm(Request $request, Policy $policy, Payment $payment): JsonResponse
    {
        // Authorization checks.
        if ($policy->agent_id !== 2) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        if ($payment->policy_id !== $policy->id) {
            return response()->json(['success' => false, 'message' => 'El pago no pertenece a esta póliza'], 422);
        }

        if ($payment->status === PaymentStatus::Paid) {
            return response()->json(['success' => false, 'message' => 'El pago ya fue registrado'], 422);
        }

        if ($payment->status === PaymentStatus::Waived) {
            return response()->json(['success' => false, 'message' => 'El pago fue exonerado y no puede registrarse'], 422);
        }

        // Block manual registration on domiciliado policies — those payments
        // are settled by the scheduled job, not the agent.
        if ($policy->isDomiciliado()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta póliza es de cobro domiciliado; los pagos se registran automáticamente.',
            ], 422);
        }

        $validated = $request->validate([
            'amount_paid'    => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::in(array_column(PaymentMethod::cases(), 'value'))],
            'paid_at'        => ['required', 'date', 'before_or_equal:today'],
            'reference'      => ['nullable', 'string', 'max:255'],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ]);

        $amountPaid = (float) $validated['amount_paid'];

        // Accumulate against any previous partial payments.
        $totalPaid = (float) $payment->amount_paid + $amountPaid;
        $amountDue = (float) $payment->amount_due;

        // Status: paid if total ≥ due (within a cent), partial otherwise.
        $newStatus = ($totalPaid + 0.005 >= $amountDue)
            ? PaymentStatus::Paid
            : PaymentStatus::Partial;

        DB::transaction(function () use ($payment, $totalPaid, $newStatus, $validated, $request) {
            $payment->update([
                'amount_paid'    => $totalPaid,
                'status'         => $newStatus,
                'paid_at'        => $newStatus === PaymentStatus::Paid ? $validated['paid_at'] : $payment->paid_at,
                'payment_method' => $validated['payment_method'],
                'reference'      => $validated['reference'] ?? $payment->reference,
                'notes'          => $validated['notes'] ?? $payment->notes,
                'recorded_by'    => 2
            ]);
        });

        $payment->refresh();

        return response()->json([
            'success' => true,
            'message' => $newStatus === PaymentStatus::Paid
                ? 'Pago registrado correctamente'
                : 'Pago parcial registrado. Pendiente: $' . number_format($amountDue - $totalPaid, 2),
            'payment' => [
                'id'                 => $payment->id,
                'installment_number' => $payment->installment_number,
                'status'             => $payment->status->value,
                'status_label'       => $payment->status->label(),
                'amount_due'         => (float) $payment->amount_due,
                'amount_paid'        => (float) $payment->amount_paid,
                'remaining'          => $payment->remainingAmount(),
                'paid_at'            => $payment->paid_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/polizas/{policy}/pagos/{payment}/revertir
     *
     * Undo a payment registration (within a grace window).
     * Useful if the agent registers the wrong amount or wrong installment.
     */
    public function revert(Request $request, Policy $policy, Payment $payment): JsonResponse
    {
        if ($policy->agent_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        if ($payment->policy_id !== $policy->id) {
            return response()->json(['success' => false, 'message' => 'El pago no pertenece a esta póliza'], 422);
        }

        if (! in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::Partial], true)) {
            return response()->json(['success' => false, 'message' => 'Este pago no se puede revertir'], 422);
        }

        // Only the same agent who recorded the payment can revert it, within 7 days.
        $hoursSincePaid = $payment->paid_at?->diffInHours(now()) ?? PHP_INT_MAX;
        if ($hoursSincePaid > 24 * 7) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se puede revertir un pago dentro de los 7 días posteriores',
            ], 422);
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'amount_paid'    => 0,
                'status'         => PaymentStatus::Pending,
                'paid_at'        => null,
                'payment_method' => null,
                'reference'      => null,
                'recorded_by'    => null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Pago revertido',
        ]);
    }
}

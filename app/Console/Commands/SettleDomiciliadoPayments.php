<?php

namespace App\Console\Commands;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Scheduled command — runs daily to auto-mark domiciliado payments as paid
 * once their due date has passed.
 *
 * Rationale: a domiciliado policy is paid automatically by the insurer
 * via card/account charge. The agent never registers these. From the
 * brokerage's perspective they should be considered "paid" on the due
 * date so they don't pollute the urgency dashboard.
 *
 * If a domiciliado charge actually fails, the insurer notifies the agent
 * separately and the agent manually marks the payment as failed/overdue
 * via the UI. This command is the "happy path".
 */
class SettleDomiciliadoPayments extends Command
{
    protected $signature = 'payments:settle-domiciliado
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Auto-mark domiciliado payments as paid when their due date arrives';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        // Pending or Partial payments whose due date is today or earlier,
        // belonging to policies with tipo_pago = domiciliado.
        $payments = Payment::query()
            ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Partial->value])
            ->whereDate('due_date', '<=', now()->toDateString())
            ->whereHas(
                'policy',
                fn($q) =>
                $q->where('tipo_pago', PaymentType::Domiciliado->value)
            )
            ->with('policy:id,policy_number,tipo_pago')
            ->get();

        if ($payments->isEmpty()) {
            $this->info('No hay pagos domiciliados pendientes de liquidar.');
            return self::SUCCESS;
        }

        $this->info("Encontrados {$payments->count()} pago(s) para liquidar:");

        $settled = 0;
        foreach ($payments as $payment) {
            $this->line(sprintf(
                '  • Póliza %s · Pago #%d · Vence %s · $%s',
                $payment->policy->policy_number,
                $payment->installment_number,
                $payment->due_date->toDateString(),
                number_format($payment->amount_due, 2),
            ));

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($payment) {
                $payment->update([
                    'amount_paid'    => $payment->amount_due,
                    'status'         => PaymentStatus::Paid,
                    'paid_at'        => $payment->due_date->isPast() ? $payment->due_date : now(),
                    'payment_method' => PaymentMethod::Card->value, // domiciliado is virtually always card/account
                    'reference'      => 'Cargo automático (domiciliado)',
                    // recorded_by stays null — the system did it, not a user
                ]);
            });

            $settled++;
        }

        if ($dryRun) {
            $this->warn('(dry-run) No se realizaron cambios. Quitar --dry-run para liquidar.');
        } else {
            $this->info("✓ Liquidados {$settled} pago(s) domiciliados.");
        }

        return self::SUCCESS;
    }
}

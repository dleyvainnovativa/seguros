<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\PolicyStatus;
use App\Models\Policy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PolizasController extends Controller
{
    /**
     * GET /polizas
     *
     * Dashboard view: every policy for this agent, sorted by the
     * urgency of its next pending payment. Overdue first, then
     * by ascending due_date.
     */
    public function index(Request $request): View
    {
        $agent = $request->user();

        // Eager-load relations needed by the view to avoid N+1 queries.
        // The `nextPayment` relation pulls only the soonest unpaid payment
        // per policy — the one that drives urgency.
        $policies = Policy::query()
            ->where('agent_id', $agent->id)
            ->with([
                'client:id,full_name,tax_id,phone,email',
                'insuranceCompany:id,name,short_name',
                'nextPayment',
            ])
            ->withCount([
                'payments as pending_payments_count' => fn($q) =>
                $q->whereIn('status', [
                    PaymentStatus::Pending->value,
                    PaymentStatus::Partial->value,
                    PaymentStatus::Overdue->value,
                ]),
            ])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->toString();
                $q->where(function ($q) use ($search) {
                    $q->where('policy_number', 'like', "%{$search}%")
                        ->orWhereHas('client', fn($q) =>
                        $q->where('full_name', 'like', "%{$search}%")
                            ->orWhere('tax_id', 'like', "%{$search}%"));
                });
            })
            ->when(
                $request->filled('status'),
                fn($q) =>
                $q->where('status', $request->string('status'))
            )
            ->when($request->filled('urgency'), function ($q) use ($request) {
                // Filter by urgency band; we'll compute the actual days
                // in PHP after pulling rows since SQL ranges across drivers
                // get tricky with date math.
                // Here we narrow the SQL side: only policies with a pending payment.
                $q->whereHas(
                    'payments',
                    fn($q) =>
                    $q->whereIn('status', [
                        PaymentStatus::Pending->value,
                        PaymentStatus::Partial->value,
                    ])
                );
            })
            ->get()
            ->map(function (Policy $policy) {
                // Attach computed urgency band for the view.
                $policy->urgency = $this->computeUrgency($policy);
                return $policy;
            })
            // Filter by urgency band AFTER computing (the SQL side narrowed it).
            ->when(
                $request->filled('urgency'),
                fn($collection) =>
                $collection->where('urgency.key', $request->string('urgency')->toString())
            )
            // Sort: overdue first, then by days until due ascending.
            // Policies with no pending payment go to the end.
            ->sortBy([
                ['urgency.order', 'asc'],
                ['urgency.days', 'asc'],
            ])
            ->values();

        $summary = $this->buildSummary($policies);

        return view('polizas.index', [
            'policies' => $policies,
            'summary'  => $summary,
            'filters'  => [
                'search'  => $request->input('search', ''),
                'status'  => $request->input('status', ''),
                'urgency' => $request->input('urgency', ''),
            ],
            'statusOptions' => PolicyStatus::cases(),
        ]);
    }

    /**
     * Compute the urgency band for a policy based on its next pending payment.
     *
     * Returns an object with:
     *   - key:        'overdue' | 'critical' | 'soon' | 'upcoming' | 'comfortable' | 'none'
     *   - label:      Spanish label for the badge
     *   - badgeClass: Bootstrap badge class
     *   - rowClass:   Bootstrap row-state class
     *   - icon:       Font Awesome icon
     *   - days:       integer (negative = overdue, large = far away, PHP_INT_MAX = no payment)
     *   - order:      sort priority (lower = more urgent)
     */
    private function computeUrgency(Policy $policy): object
    {
        $next = $policy->nextPayment;

        if (! $next) {
            return (object) [
                'key'        => 'none',
                'label'      => 'Sin pagos pendientes',
                'badgeClass' => 'bg-secondary',
                'rowClass'   => '',
                'icon'       => 'fa-check',
                'days'       => PHP_INT_MAX,
                'order'      => 5,
            ];
        }

        $days = (int) now()->startOfDay()->diffInDays(
            $next->due_date->startOfDay(),
            absolute: false,
        );

        return match (true) {
            $days < 0  => (object) [
                'key'        => 'overdue',
                'label'      => 'Vencido hace ' . abs($days) . ' ' . (abs($days) === 1 ? 'día' : 'días'),
                'badgeClass' => 'bg-danger',
                'rowClass'   => 'table-danger',
                'icon'       => 'fa-triangle-exclamation',
                'days'       => $days,
                'order'      => 0,
            ],
            $days <= 3 => (object) [
                'key'        => 'critical',
                'label'      => $days === 0 ? 'Vence hoy' : "Vence en {$days} día" . ($days === 1 ? '' : 's'),
                'badgeClass' => 'bg-danger',
                'rowClass'   => 'table-warning',
                'icon'       => 'fa-bell',
                'days'       => $days,
                'order'      => 1,
            ],
            $days <= 7 => (object) [
                'key'        => 'soon',
                'label'      => "Vence en {$days} días",
                'badgeClass' => 'bg-warning text-dark',
                'rowClass'   => '',
                'icon'       => 'fa-clock',
                'days'       => $days,
                'order'      => 2,
            ],
            $days <= 15 => (object) [
                'key'        => 'upcoming',
                'label'      => "Vence en {$days} días",
                'badgeClass' => 'bg-info text-dark',
                'rowClass'   => '',
                'icon'       => 'fa-calendar-day',
                'days'       => $days,
                'order'      => 3,
            ],
            default => (object) [
                'key'        => 'comfortable',
                'label'      => "Vence en {$days} días",
                'badgeClass' => 'bg-success',
                'rowClass'   => '',
                'icon'       => 'fa-calendar-check',
                'days'       => $days,
                'order'      => 4,
            ],
        };
    }

    /**
     * Aggregated counts for the summary cards at the top.
     */
    private function buildSummary($policies): array
    {
        $counts = $policies->countBy(fn($p) => $p->urgency->key);
        $totalDue = $policies
            ->filter(fn($p) => $p->urgency->key !== 'none')
            ->sum(fn($p) => (float) $p->nextPayment->amount_due);

        return [
            'overdue'     => $counts->get('overdue', 0),
            'critical'    => $counts->get('critical', 0),
            'soon'        => $counts->get('soon', 0),
            'upcoming'    => $counts->get('upcoming', 0),
            'comfortable' => $counts->get('comfortable', 0),
            'none'        => $counts->get('none', 0),
            'total'       => $policies->count(),
            'total_due'   => $totalDue,
        ];
    }

    /**
     * GET /polizas/cargar
     *
     * Show the upload form. Actual processing is done by
     * PolizaController::extract() (the API endpoint).
     */
    public function create(Request $request): View
    {
        return view('polizas.upload');
    }

    /**
     * GET /polizas/{policy}
     *
     * Detail view for a single policy — client info, items, payments,
     * and a full timeline.
     */
    public function show(Request $request, Policy $policy): View
    {
        // Authorization: only the agent who owns the policy can view it.
        // (admins should be allowed too, but that's a separate gate)
        abort_if($policy->agent_id !== $request->user()->id, 403);

        $policy->load([
            'client',
            'insuranceCompany',
            'agent:id,name,email',
            'items',
            'payments' => fn($q) => $q->orderBy('installment_number'),
            'payments.recorder:id,name',
        ]);

        // Build computed properties for the view.
        $payments = $policy->payments;
        $totalDue  = (float) $payments->sum('amount_due');
        $totalPaid = (float) $payments->sum('amount_paid');
        $progressPct = $totalDue > 0
            ? min(100, round(($totalPaid / $totalDue) * 100))
            : 0;

        // Annotate each payment with urgency info, same logic as the index.
        $payments->each(function ($payment) {
            $payment->urgency = $this->paymentUrgency($payment);
        });

        // Find the next pending payment for the call-to-action card.
        $nextPayment = $payments->first(
            fn($p) =>
            in_array($p->status, [
                PaymentStatus::Pending,
                PaymentStatus::Partial,
                PaymentStatus::Overdue,
            ], true)
        );

        // Group items by type for the items section.
        $itemsByType = $policy->items->groupBy(fn($i) => $i->item_type->value);

        return view('polizas.show', [
            'policy'      => $policy,
            'payments'    => $payments,
            'nextPayment' => $nextPayment,
            'itemsByType' => $itemsByType,
            'stats'       => [
                'total_due'    => $totalDue,
                'total_paid'   => $totalPaid,
                'remaining'    => $totalDue - $totalPaid,
                'progress_pct' => $progressPct,
                'paid_count'   => $payments->where('status', PaymentStatus::Paid)->count(),
                'total_count'  => $payments->count(),
            ],
        ]);
    }

    /**
     * Urgency for a single payment row (lighter than the policy-level one).
     */
    private function paymentUrgency(\App\Models\Payment $payment): object
    {
        // Already-paid payments are neutral.
        if ($payment->status === PaymentStatus::Paid) {
            return (object) [
                'key'        => 'paid',
                'badgeClass' => 'bg-success',
                'rowClass'   => '',
                'icon'       => 'fa-check',
            ];
        }

        if ($payment->status === PaymentStatus::Waived) {
            return (object) [
                'key'        => 'waived',
                'badgeClass' => 'bg-light text-dark',
                'rowClass'   => 'text-muted',
                'icon'       => 'fa-ban',
            ];
        }

        $days = (int) now()->startOfDay()->diffInDays(
            $payment->due_date->startOfDay(),
            absolute: false,
        );

        return match (true) {
            $days < 0   => (object) ['key' => 'overdue',  'badgeClass' => 'bg-danger',           'rowClass' => 'table-danger',  'icon' => 'fa-triangle-exclamation'],
            $days <= 3  => (object) ['key' => 'critical', 'badgeClass' => 'bg-danger',           'rowClass' => 'table-warning', 'icon' => 'fa-bell'],
            $days <= 7  => (object) ['key' => 'soon',     'badgeClass' => 'bg-warning text-dark', 'rowClass' => '',              'icon' => 'fa-clock'],
            $days <= 15 => (object) ['key' => 'upcoming', 'badgeClass' => 'bg-info text-dark',   'rowClass' => '',              'icon' => 'fa-calendar-day'],
            default     => (object) ['key' => 'far',      'badgeClass' => 'bg-light text-dark',  'rowClass' => '',              'icon' => 'fa-calendar'],
        };
    }
}

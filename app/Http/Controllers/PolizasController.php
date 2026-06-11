<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\PolicyStatus;
use App\Models\Policy;
use App\Services\Payments\PaymentScheduleGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                $request->filled('insurance_company_id'),
                fn($q) =>
                $q->where('insurance_company_id', $request->integer('insurance_company_id'))
            )
            ->when(
                $request->filled('payment_period'),
                fn($q) =>
                $q->where('payment_period', $request->string('payment_period'))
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
                'search'               => $request->input('search', ''),
                'insurance_company_id' => $request->input('insurance_company_id', ''),
                'payment_period'       => $request->input('payment_period', ''),
                'urgency'              => $request->input('urgency', ''),
            ],
            'insuranceCompanies' => \App\Models\InsuranceCompany::active()->orderBy('name')->get(),
            'paymentPeriods'     => \App\Enums\PaymentPeriod::cases(),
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

    /**
     * GET /polizas/{policy}/editar
     *
     * Show the edit form.
     */
    public function edit(Request $request, Policy $policy): View
    {
        abort_if($policy->agent_id !== $request->user()->id, 403);

        $policy->load(['client', 'insuranceCompany', 'items', 'payments']);

        return view('polizas.edit', [
            'policy'             => $policy,
            'insuranceCompanies' => \App\Models\InsuranceCompany::active()->orderBy('name')->get(),
            'policyTypes'        => \App\Enums\PolicyType::cases(),
            'policyStatuses'     => \App\Enums\PolicyStatus::cases(),
            'paymentPeriods'     => \App\Enums\PaymentPeriod::cases(),
            'paymentTypes'       => \App\Enums\PaymentType::cases(),
            'clientTypes'        => \App\Enums\ClientType::cases(),
            'collectedTotal'     => (float) $policy->payments->where('amount_paid', '>', 0)->sum('amount_paid'),
        ]);
    }

    /**
     * PATCH /polizas/{policy}
     *
     * Save edits. If any schedule-affecting field changes, the payment
     * schedule is rebuilt — but already-paid installments are preserved.
     */
    public function update(
        Request $request,
        Policy $policy,
        PaymentScheduleGenerator $rebuilder,
    ): \Illuminate\Http\RedirectResponse {
        abort_if($policy->agent_id !== $request->user()->id, 403);

        $rules = [
            // Client
            'client.full_name'       => ['required', 'string', 'max:255'],
            'client.client_type'     => ['required', 'in:individual,company'],
            'client.tax_id'          => ['nullable', 'string', 'max:13', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{0,3}$/'],
            'client.tax_id_complete' => ['boolean'],
            'client.email'           => ['nullable', 'email', 'max:255'],
            'client.phone'           => ['nullable', 'string', 'max:32'],
            'client.phone_alt'       => ['nullable', 'string', 'max:32'],
            'client.address_line'    => ['nullable', 'string', 'max:255'],
            'client.city'            => ['nullable', 'string', 'max:120'],
            'client.state'           => ['nullable', 'string', 'max:120'],
            'client.postal_code'     => ['nullable', 'string', 'max:10'],

            // Policy
            'policy.insurance_company_id' => ['required', 'exists:insurance_companies,id'],
            'policy.policy_type'          => ['required', 'in:auto,life,home,health,business,other'],
            'policy.status'               => ['required', 'in:pending_review,active,expired,cancelled,renewed'],
            'policy.start_date'           => ['required', 'date'],
            'policy.end_date'             => ['required', 'date', 'after:policy.start_date'],
            'policy.net_premium'          => ['required', 'numeric', 'min:0'],
            'policy.total_premium'        => ['required', 'numeric', 'min:0'],
            'policy.currency'             => ['required', 'string', 'size:3'],
            'policy.payment_period'       => ['required', 'in:monthly,quarterly,semiannual,annual,single'],
            'policy.tipo_pago'            => ['required', 'in:manual,domiciliado'],
            'policy.installments_total'   => ['required', 'integer', 'min:1', 'max:120'],
            'policy.notes'                => ['nullable', 'string', 'max:5000'],

            // Whether to rebuild the schedule (checkbox)
            'rebuild_schedule' => ['nullable', 'boolean'],
        ];

        $validated = $request->validate($rules);

        // Detect schedule-affecting changes.
        $scheduleFields = [
            'start_date',
            'end_date',
            'total_premium',
            'payment_period',
            'installments_total'
        ];
        $scheduleChanged = false;
        foreach ($scheduleFields as $f) {
            if ((string) $policy->{$f} !== (string) $validated['policy'][$f]) {
                $scheduleChanged = true;
                break;
            }
        }

        DB::transaction(function () use ($policy, $validated, $rebuilder, $scheduleChanged) {
            // Update client.
            $clientData = $validated['client'];
            $clientData['tax_id_complete'] = (bool) ($clientData['tax_id_complete'] ?? false);
            $clientData['tax_id'] = $clientData['tax_id']
                ? strtoupper(preg_replace('/\s/', '', $clientData['tax_id']))
                : null;
            $policy->client->update($clientData);

            // Update policy.
            $policyData = $validated['policy'];
            $policyData['installment_amount'] = round(
                (float) $policyData['total_premium'] / max(1, (int) $policyData['installments_total']),
                2,
            );
            $policy->update($policyData);

            // Rebuild schedule if the agent opted in AND something relevant changed.
            $rebuild = $scheduleChanged && (bool) ($validated['rebuild_schedule'] ?? false);
            if ($rebuild) {
                $rebuilder->rebuild($policy->fresh());
            }
        });

        return redirect()
            ->route('polizas.show', $policy)
            ->with('success', 'Póliza actualizada correctamente.');
    }
}

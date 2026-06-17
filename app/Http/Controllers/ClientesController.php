<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\PolicyStatus;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientesController extends Controller
{
    /**
     * GET /clientes
     *
     * List of all clients owned by this agent, with policy counts
     * and total premium aggregated per client. Default order is by
     * most recent activity (newest policy).
     */
    public function index(Request $request): View
    {
        $agent = $request->user();

        // ── Base filtered query (shared by summary + table) ──────────────
        $applyFilters = function ($q) use ($request) {
            $q->where('agent_id', $request->user()->id)
                ->when($request->filled('search'), function ($q) use ($request) {
                    $search = $request->string('search')->toString();
                    $q->where(function ($q) use ($search) {
                        $q->where('full_name', 'like', "%{$search}%")
                            ->orWhere('tax_id', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->when(
                    $request->filled('type'),
                    fn($q) =>
                    $q->where('client_type', $request->string('type'))
                )
                ->when($request->input('rfc_status'), function ($q, $status) {
                    if ($status === 'incomplete') {
                        $q->whereNotNull('tax_id')->where('tax_id_complete', false);
                    } elseif ($status === 'missing') {
                        $q->whereNull('tax_id');
                    } elseif ($status === 'complete') {
                        $q->where('tax_id_complete', true);
                    }
                });
        };

        // ── Summary cards — aggregates across the WHOLE filtered set ──────
        $summaryBase = Client::query()->tap($applyFilters);

        $summary = [
            'total'          => (clone $summaryBase)->count(),
            'individual'     => (clone $summaryBase)->where('client_type', 'individual')->count(),
            'company'        => (clone $summaryBase)->where('client_type', 'company')->count(),
            'incomplete_rfc' => (clone $summaryBase)->whereNotNull('tax_id')->where('tax_id_complete', false)->count(),
            'total_premium'  => (float) (clone $summaryBase)
                ->withSum([
                    'policies as tp' => fn($q) =>
                    $q->where('status', PolicyStatus::Active->value)
                ], 'total_premium')
                ->get()
                ->sum('tp'),
        ];

        // ── Paginated table ──────────────────────────────────────────────
        $clients = Client::query()
            ->tap($applyFilters)
            ->withCount([
                'policies as policies_count',
                'policies as active_policies_count' => fn($q) =>
                $q->where('status', PolicyStatus::Active->value),
            ])
            ->withSum(
                [
                    'policies as total_premium_sum' => fn($q) =>
                    $q->where('status', PolicyStatus::Active->value)
                ],
                'total_premium'
            )
            ->withMax('policies as last_policy_at', 'created_at')
            // NULLS LAST across MySQL and PostgreSQL: NULL → 1 sorts after value → 0.
            ->orderByRaw('last_policy_at IS NULL ASC')
            ->orderByDesc('last_policy_at')
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('clientes.index', [
            'clients' => $clients,
            'summary' => $summary,
            'filters' => [
                'search'     => $request->input('search', ''),
                'type'       => $request->input('type', ''),
                'rfc_status' => $request->input('rfc_status', ''),
            ],
        ]);
    }

    /**
     * GET /clientes/{client}
     *
     * Detail page: client info on the left, full policy list on the right,
     * with a payment-history summary at the bottom.
     */
    public function show(Request $request, Client $client): View
    {
        abort_if($client->agent_id !== $request->user()->id, 403);

        $client->load([
            'policies' => fn($q) => $q->orderByDesc('start_date'),
            'policies.insuranceCompany:id,name,short_name',
            'policies.nextPayment',
        ]);

        // Annotate each policy with urgency (same logic as elsewhere).
        $client->policies->each(function ($policy) {
            $policy->urgency = $this->computeUrgency($policy);
            $policy->pending_payments_count = $policy->payments()
                ->whereIn('status', [
                    PaymentStatus::Pending->value,
                    PaymentStatus::Partial->value,
                    PaymentStatus::Overdue->value,
                ])
                ->count();
        });

        $stats = [
            'policies_total'  => $client->policies->count(),
            'policies_active' => $client->policies
                ->where('status', PolicyStatus::Active)->count(),
            'lifetime_premium' => (float) $client->policies->sum('total_premium'),
            'active_premium'   => (float) $client->policies
                ->where('status', PolicyStatus::Active)
                ->sum('total_premium'),
            'oldest_policy'    => $client->policies->min('start_date'),
            'next_due_date'    => $client->policies
                ->filter(fn($p) => $p->nextPayment)
                ->sortBy(fn($p) => $p->nextPayment->due_date)
                ->first()?->nextPayment?->due_date,
            'overdue_count'    => $client->policies
                ->filter(fn($p) => $p->urgency->key === 'overdue')
                ->count(),
        ];

        return view('clientes.show', [
            'client' => $client,
            'stats'  => $stats,
        ]);
    }

    private function computeUrgency(\App\Models\Policy $policy): object
    {
        $next = $policy->nextPayment;

        if (! $next) {
            return (object) [
                'key' => 'none',
                'label' => 'Sin pagos pendientes',
                'badgeClass' => 'bg-secondary',
                'rowClass' => '',
                'icon' => 'fa-check',
                'days' => PHP_INT_MAX,
            ];
        }

        $days = (int) now()->startOfDay()->diffInDays(
            $next->due_date->startOfDay(),
            absolute: false,
        );

        return match (true) {
            $days < 0   => (object) ['key' => 'overdue',     'label' => 'Vencido hace ' . abs($days) . ' día' . (abs($days) === 1 ? '' : 's'), 'badgeClass' => 'bg-danger',            'rowClass' => 'table-danger',  'icon' => 'fa-triangle-exclamation', 'days' => $days],
            $days <= 3  => (object) ['key' => 'critical',    'label' => $days === 0 ? 'Vence hoy' : "Vence en {$days} día" . ($days === 1 ? '' : 's'), 'badgeClass' => 'bg-danger', 'rowClass' => 'table-warning', 'icon' => 'fa-bell',                 'days' => $days],
            $days <= 7  => (object) ['key' => 'soon',        'label' => "Vence en {$days} días", 'badgeClass' => 'bg-warning text-dark', 'rowClass' => '', 'icon' => 'fa-clock',         'days' => $days],
            $days <= 15 => (object) ['key' => 'upcoming',    'label' => "Vence en {$days} días", 'badgeClass' => 'bg-info text-dark',    'rowClass' => '', 'icon' => 'fa-calendar-day',  'days' => $days],
            default     => (object) ['key' => 'comfortable', 'label' => "Vence en {$days} días", 'badgeClass' => 'bg-success',           'rowClass' => '', 'icon' => 'fa-calendar-check', 'days' => $days],
        };
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\InsuranceCompany;
use App\Models\Policy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsController extends Controller
{
    /**
     * Commission rate applied to net_premium. Hardcoded for v1 — promote
     * to a config value or per-company rule when commissions get serious.
     */
    private const COMMISSION_RATE = 0.08;

    /**
     * GET /reportes
     *
     * Aggregated report: four KPI cards (net premium, total premium,
     * estimated commissions, policy count) + filtered policy list.
     *
     * All KPIs respect the active filters so the cards always describe
     * the same dataset as the table below.
     */
    public function index(Request $request): View
    {
        $agent = $request->user();

        // Base query — agent-scoped. Apply filters here so KPIs and the
        // table operate on identical row sets.
        $query = Policy::query()
            ->where('agent_id', $agent->id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->toString();
                $q->where(function ($q) use ($search) {
                    $q->where('policy_number', 'like', "%{$search}%")
                        ->orWhereHas(
                            'client',
                            fn($q) =>
                            $q->where('full_name', 'like', "%{$search}%")
                                ->orWhere('tax_id', 'like', "%{$search}%")
                        );
                });
            })
            ->when(
                $request->filled('insurance_company_id'),
                fn($q) =>
                $q->where('insurance_company_id', $request->integer('insurance_company_id'))
            );

        // Payment due-date filter (month picker or custom range). Matches any
        // policy with a payment (paid or not) whose due_date is in the window.
        [$dueFrom, $dueTo] = $this->resolvePaymentDateRange($request);
        if ($dueFrom || $dueTo) {
            $query->whereHas('payments', function ($q) use ($dueFrom, $dueTo) {
                if ($dueFrom) {
                    $q->whereDate('due_date', '>=', $dueFrom);
                }
                if ($dueTo) {
                    $q->whereDate('due_date', '<=', $dueTo);
                }
            });
        }

        // ── KPI cards — single aggregate query ──────────────────────────
        // Pull sums and count in one DB roundtrip rather than four.
        $totals = (clone $query)
            ->selectRaw('
                COUNT(*)               as policy_count,
                COALESCE(SUM(net_premium),   0) as net_total,
                COALESCE(SUM(total_premium), 0) as total_total
            ')
            ->first();

        $netTotal      = (float) $totals->net_total;
        $totalTotal    = (float) $totals->total_total;
        $policyCount   = (int)   $totals->policy_count;
        $commissions   = round($netTotal * self::COMMISSION_RATE, 2);

        // ── Table rows ──────────────────────────────────────────────────
        // Same eager-loading as the dashboard so the partial works identically.
        $policies = (clone $query)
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
            ->orderByDesc('start_date')
            ->paginate(20)
            ->withQueryString();

        // Attach urgency to the current page rows only.
        $policies->getCollection()->transform(function (Policy $policy) {
            $policy->urgency = $this->computeUrgency($policy);
            return $policy;
        });

        return view('polizas.reports', [
            'kpis' => [
                'net_total'    => $netTotal,
                'total_total'  => $totalTotal,
                'commissions'  => $commissions,
                'commission_rate' => self::COMMISSION_RATE,
                'policy_count' => $policyCount,
            ],
            'policies'           => $policies,
            'insuranceCompanies' => InsuranceCompany::active()->orderBy('name')->get(),
            'filters'            => [
                'search'               => $request->input('search', ''),
                'insurance_company_id' => $request->input('insurance_company_id', ''),
                'due_month'            => $request->input('due_month', ''),
                'due_from'             => $request->input('due_from', ''),
                'due_to'               => $request->input('due_to', ''),
            ],
        ]);
    }

    /**
     * Same urgency logic as PolizasController so the shared partial works.
     * Kept local rather than extracted to a service — it's view-layer
     * concern and small enough to live here.
     */
    /**
     * Resolve the payment due-date filter into [from, to] date strings.
     * Custom range wins; otherwise a 'YYYY-MM' month expands to its bounds.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function resolvePaymentDateRange(Request $request): array
    {
        $from = $request->input('due_from');
        $to   = $request->input('due_to');

        if ($from || $to) {
            return [
                $from ? \Carbon\Carbon::parse($from)->toDateString() : null,
                $to   ? \Carbon\Carbon::parse($to)->toDateString()   : null,
            ];
        }

        $month = $request->input('due_month');
        if ($month) {
            try {
                $start = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
                return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
            } catch (\Throwable $e) {
                return [null, null];
            }
        }

        return [null, null];
    }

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
            $days < 0  => (object) ['key' => 'overdue',     'label' => 'Vencido hace ' . abs($days) . ' día' . (abs($days) === 1 ? '' : 's'), 'badgeClass' => 'bg-danger',            'rowClass' => 'table-danger',  'icon' => 'fa-triangle-exclamation', 'days' => $days, 'order' => 0],
            $days <= 3 => (object) ['key' => 'critical',    'label' => $days === 0 ? 'Vence hoy' : "Vence en {$days} día" . ($days === 1 ? '' : 's'), 'badgeClass' => 'bg-danger', 'rowClass' => 'table-warning', 'icon' => 'fa-bell',                 'days' => $days, 'order' => 1],
            $days <= 7 => (object) ['key' => 'soon',        'label' => "Vence en {$days} días", 'badgeClass' => 'bg-warning text-dark', 'rowClass' => '', 'icon' => 'fa-clock',         'days' => $days, 'order' => 2],
            $days <= 15 => (object) ['key' => 'upcoming',   'label' => "Vence en {$days} días", 'badgeClass' => 'bg-info text-dark',    'rowClass' => '', 'icon' => 'fa-calendar-day',  'days' => $days, 'order' => 3],
            default    => (object) ['key' => 'comfortable', 'label' => "Vence en {$days} días", 'badgeClass' => 'bg-success',           'rowClass' => '', 'icon' => 'fa-calendar-check', 'days' => $days, 'order' => 4],
        };
    }
}

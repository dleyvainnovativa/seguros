{{-- resources/views/polizas/partials/policy_card.blade.php --}}
{{--
    Mobile list-tile for a policy. Balanced density:
    headline (urgency + next payment) + client + policy/insurer + amount/status.
    Expects the same $policy shape as policy_row.blade.php.
--}}
<a href="{{ route('polizas.show', $policy) }}"
    class="policy-tile list-group-item list-group-item-action
          @if($policy->urgency->key === 'overdue') policy-tile--overdue @endif">

    {{-- Headline row: urgency left, amount right --}}
    <div class="d-flex justify-content-between align-items-start mb-2">
        <div class="d-flex align-items-center">
            <i class="fa-solid {{ $policy->urgency->icon }} me-2 fs-5
                @if($policy->urgency->key === 'overdue') text-danger
                @elseif($policy->urgency->key === 'critical') text-danger
                @elseif($policy->urgency->key === 'soon') text-warning
                @elseif($policy->urgency->key === 'upcoming') text-info
                @elseif($policy->urgency->key === 'comfortable') text-success
                @else text-secondary @endif"></i>
            <div>
                <div class="fw-semibold lh-1">
                    @if($policy->nextPayment)
                    {{ $policy->nextPayment->due_date->isoFormat('D MMM YYYY') }}
                    @else
                    Sin pago pendiente
                    @endif
                </div>
                <span class="badge {{ $policy->urgency->badgeClass }} mt-1">
                    {{ $policy->urgency->label }}
                </span>
            </div>
        </div>
        <div class="text-end">
            <div class="money fw-semibold">
                @if($policy->nextPayment)
                ${{ number_format($policy->nextPayment->amount_due, 2) }}
                @else
                <span class="text-muted">—</span>
                @endif
            </div>
            <span class="badge {{ $policy->status->badgeClass() }} mt-1">
                {{ $policy->status->label() }}
            </span>
        </div>
    </div>

    {{-- Client --}}
    <div class="d-flex align-items-center mb-1">
        <i class="fa-solid fa-user text-muted me-2" style="width:16px"></i>
        <span class="fw-medium">{{ $policy->client->full_name }}</span>
        @if($policy->client->tax_id && !($policy->client->tax_id_complete ?? true))
        <i class="fa-solid fa-triangle-exclamation text-warning ms-1 small" title="RFC incompleto"></i>
        @elseif(!$policy->client->tax_id)
        <span class="badge bg-warning text-dark ms-2 small">Sin RFC</span>
        @endif
    </div>

    {{-- Policy + insurer --}}
    <div class="d-flex align-items-center text-muted small">
        <i class="fa-solid {{ $policy->policy_type->icon() }} me-2" style="width:16px"></i>
        <span class="font-monospace">{{ $policy->policy_number }}</span>
        <span class="mx-1">·</span>
        <span>{{ $policy->insuranceCompany->short_name ?? $policy->insuranceCompany->name }}</span>
    </div>
</a>
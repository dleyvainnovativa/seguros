{{-- resources/views/polizas/partials/policy_row.blade.php --}}
{{--
    Single row of a policies table.
    Expects: $policy with urgency, client, insuranceCompany, nextPayment, pending_payments_count.
    Shared between polizas.index and polizas.reports.
--}}
<tr class="{{ $policy->urgency->rowClass }}">
    {{-- Urgency cell - the primary signal --}}
    <td class="ps-4">
        <div class="d-flex align-items-center">
            <i class="fa-solid {{ $policy->urgency->icon }} me-2 fs-5
                @if($policy->urgency->key === 'overdue') text-danger
                @elseif($policy->urgency->key === 'critical') text-danger
                @elseif($policy->urgency->key === 'soon') text-warning
                @elseif($policy->urgency->key === 'upcoming') text-info
                @elseif($policy->urgency->key === 'comfortable') text-success
                @else text-secondary @endif"></i>
            <div>
                <div class="fw-semibold">
                    @if($policy->nextPayment)
                    {{ $policy->nextPayment->due_date->isoFormat('D MMM YYYY') }}
                    @else
                    —
                    @endif
                </div>
                <div class="small">
                    <span class="badge {{ $policy->urgency->badgeClass }}">
                        {{ $policy->urgency->label }}
                    </span>
                </div>
            </div>
        </div>
    </td>

    {{-- Client --}}
    <td>
        <div class="fw-semibold">{{ $policy->client->full_name }}</div>
        <div class="small text-muted">
            @if($policy->client->tax_id)
            <span class="font-monospace">{{ $policy->client->tax_id }}</span>
            @unless($policy->client->tax_id_complete ?? true)
            <i class="fa-solid fa-triangle-exclamation text-warning ms-1"
                title="RFC incompleto"></i>
            @endunless
            @else
            <span class="text-warning">Sin RFC</span>
            @endif
        </div>
    </td>

    {{-- Policy number + type --}}
    <td>
        <div class="font-monospace small">{{ $policy->policy_number }}</div>
        <div class="small text-muted">
            <i class="fa-solid {{ $policy->policy_type->icon() }} me-1"></i>
            {{ $policy->policy_type->label() }}
        </div>
    </td>

    {{-- Insurance company --}}
    <td>
        <div>{{ $policy->insuranceCompany->short_name ?? $policy->insuranceCompany->name }}</div>
        <div class="small text-muted">
            Vence {{ $policy->end_date->isoFormat('MMM YYYY') }}
        </div>
    </td>

    {{-- Amount --}}
    <td class="text-end">
        <div class="money fw-semibold">
            @if($policy->nextPayment)
            ${{ number_format($policy->nextPayment->amount_due, 2) }}
            @else
            <span class="text-muted">—</span>
            @endif
        </div>
        <div class="small text-muted">
            {{ $policy->pending_payments_count ?? 0 }} pago{{ ($policy->pending_payments_count ?? 0) === 1 ? '' : 's' }} pendiente{{ ($policy->pending_payments_count ?? 0) === 1 ? '' : 's' }}
        </div>
    </td>

    {{-- Frequency --}}
    <td>
        <span class="small">{{ $policy->payment_period->label() }}</span>
        @if(isset($policy->tipo_pago))
        <div class="small text-muted">
            <i class="fa-solid {{ $policy->tipo_pago->icon() }} me-1"></i>
            {{ $policy->tipo_pago->label() }}
        </div>
        @endif
    </td>

    {{-- Policy status --}}
    <td class="text-center">
        <span class="badge {{ $policy->status->badgeClass() }}">
            {{ $policy->status->label() }}
        </span>
    </td>

    {{-- Actions --}}
    <td class="text-end pe-4">
        @if($policy->client->phone)
        <a href="tel:{{ $policy->client->phone }}"
            class="btn btn-sm btn-outline-success"
            title="Llamar a {{ $policy->client->full_name }}">
            <i class="fa-solid fa-phone"></i>
        </a>
        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $policy->client->phone) }}"
            target="_blank"
            class="btn btn-sm btn-outline-success"
            title="WhatsApp">
            <i class="fa-brands fa-whatsapp"></i>
        </a>
        @endif
        <a href="{{ route('polizas.show', $policy) }}"
            class="btn btn-sm btn-outline-primary"
            title="Ver detalle">
            <i class="fa-solid fa-eye"></i>
        </a>
    </td>
</tr>
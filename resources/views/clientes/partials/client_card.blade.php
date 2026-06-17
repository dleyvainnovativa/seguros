{{-- resources/views/clientes/partials/client_card.blade.php --}}
{{--
    Mobile list-tile for a client. Balanced density:
    headline (avatar + name + RFC) + policy count + premium.
    Expects the same $client shape as the clientes index table.
--}}
<a href="{{ route('clientes.show', $client) }}"
    class="client-tile list-group-item list-group-item-action">

    <div class="d-flex align-items-center">
        {{-- Avatar --}}
        <span class="client-avatar me-3
            {{ $client->client_type->value === 'company' ? 'client-avatar--company' : '' }}">
            @if($client->client_type->value === 'company')
            <i class="fa-solid fa-building"></i>
            @else
            {{ mb_strtoupper(mb_substr($client->full_name, 0, 1)) }}
            @endif
        </span>

        {{-- Name + RFC --}}
        <div class="flex-grow-1 min-w-0">
            <div class="fw-semibold text-truncate">{{ $client->full_name }}</div>
            <div class="small text-muted">
                @if($client->tax_id)
                <span class="font-monospace">{{ $client->tax_id }}</span>
                @unless($client->tax_id_complete)
                <i class="fa-solid fa-triangle-exclamation text-warning ms-1" title="RFC incompleto"></i>
                @endunless
                @else
                <span class="text-warning"><i class="fa-solid fa-circle-exclamation me-1"></i>Sin RFC</span>
                @endif
            </div>
        </div>

        {{-- Premium + chevron --}}
        <div class="text-end ms-2">
            @if($client->total_premium_sum)
            <div class="money fw-semibold">${{ number_format($client->total_premium_sum, 0) }}</div>
            @endif
            <i class="fa-solid fa-chevron-right text-muted small"></i>
        </div>
    </div>

    {{-- Footer: policy count + last activity --}}
    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
        <span class="small text-muted">
            <i class="fa-solid fa-file-contract me-1"></i>
            {{ $client->policies_count }} {{ $client->policies_count === 1 ? 'póliza' : 'pólizas' }}
            @if($client->active_policies_count > 0)
            <span class="text-success">· {{ $client->active_policies_count }} activas</span>
            @endif
        </span>
        @if($client->last_policy_at)
        <span class="small text-muted">
            {{ \Carbon\Carbon::parse($client->last_policy_at)->locale('es')->diffForHumans(null, true) }}
        </span>
        @endif
    </div>
</a>
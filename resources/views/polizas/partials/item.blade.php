{{-- resources/views/polizas/partials/item.blade.php --}}
{{-- Renders one policy_item — details JSON shape depends on item_type. --}}

@php
use App\Enums\PolicyItemType;
@endphp

<div class="border rounded p-3 mb-2">
    <div class="d-flex justify-content-between align-items-start mb-1">
        <div class="fw-semibold">{{ $item->description }}</div>
        @if($item->insured_amount)
        <div class="money fw-semibold text-end">
            ${{ number_format($item->insured_amount, 2) }}
            <div class="small text-muted fw-normal">Suma asegurada</div>
        </div>
        @endif
    </div>

    @if($item->details)
    <div class="small text-muted">
        @switch($item->item_type)

        @case(PolicyItemType::Vehicle)
        <div class="row g-2 mt-1">
            @if($item->detail('vin'))
            <div class="col-sm-6"><strong>VIN:</strong> <span class="font-monospace">{{ $item->detail('vin') }}</span></div>
            @endif
            @if($item->detail('plate'))
            <div class="col-sm-6"><strong>Placa:</strong> <span class="font-monospace">{{ $item->detail('plate') }}</span></div>
            @endif
            @if($item->detail('year'))
            <div class="col-sm-4"><strong>Año:</strong> {{ $item->detail('year') }}</div>
            @endif
            @if($item->detail('make'))
            <div class="col-sm-4"><strong>Marca:</strong> {{ $item->detail('make') }}</div>
            @endif
            @if($item->detail('model'))
            <div class="col-sm-4"><strong>Modelo:</strong> {{ $item->detail('model') }}</div>
            @endif
            @if($item->detail('color'))
            <div class="col-sm-4"><strong>Color:</strong> {{ $item->detail('color') }}</div>
            @endif
        </div>
        @break

        @case(PolicyItemType::Beneficiary)
        <div class="d-flex flex-wrap gap-3 mt-1">
            @if($item->detail('name'))
            <span><strong>Nombre:</strong> {{ $item->detail('name') }}</span>
            @endif
            @if($item->detail('relationship'))
            <span><strong>Parentesco:</strong> {{ $item->detail('relationship') }}</span>
            @endif
            @if($item->detail('percentage') !== null)
            <span><strong>Porcentaje:</strong> {{ $item->detail('percentage') }}%</span>
            @endif
        </div>
        @break

        @case(PolicyItemType::Coverage)
        <div class="d-flex flex-wrap gap-3 mt-1">
            @if($item->detail('limit'))
            <span><strong>Límite:</strong> <span class="money">${{ number_format($item->detail('limit'), 2) }}</span></span>
            @endif
            @if($item->detail('deductible') !== null)
            <span><strong>Deducible:</strong> {{ $item->detail('deductible') }}%</span>
            @endif
        </div>
        @break

        @case(PolicyItemType::Property)
        <div class="d-flex flex-wrap gap-3 mt-1">
            @if($item->detail('address'))
            <span><strong>Dirección:</strong> {{ $item->detail('address') }}</span>
            @endif
            @if($item->detail('type'))
            <span><strong>Tipo:</strong> {{ $item->detail('type') }}</span>
            @endif
            @if($item->detail('sq_meters'))
            <span><strong>Superficie:</strong> {{ $item->detail('sq_meters') }} m²</span>
            @endif
        </div>
        @break

        @default
        {{-- Concept and any other / generic types: dump key/value pairs --}}
        <div class="row g-2 mt-1">
            @foreach($item->details as $key => $value)
            @if($value !== null && $value !== '')
            <div class="col-sm-6">
                <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong>
                {{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}
            </div>
            @endif
            @endforeach
        </div>
        @endswitch
    </div>
    @endif
</div>
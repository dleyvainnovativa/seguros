{{-- resources/views/clientes/show.blade.php --}}
@extends('layouts.app')

@section('title', $client->full_name . ' — Insurance Manager')

@section('content')

{{-- Breadcrumb --}}
<nav aria-label="breadcrumb" class="mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('clientes.index') }}" class="text-decoration-none">
                <i class="fa-solid fa-arrow-left me-1"></i> Clientes
            </a>
        </li>
        <li class="breadcrumb-item active">{{ $client->full_name }}</li>
    </ol>
</nav>

{{-- ─────────── Header ─────────── --}}
<div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="client-avatar client-avatar--lg
                {{ $client->client_type->value === 'company' ? 'client-avatar--company' : '' }}">
            @if($client->client_type->value === 'company')
            <i class="fa-solid fa-building"></i>
            @else
            {{ mb_strtoupper(mb_substr($client->full_name, 0, 1)) }}
            @endif
        </span>
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h3 mb-0 fw-semibold">{{ $client->full_name }}</h1>
                <span class="badge bg-light text-dark">
                    <i class="fa-solid {{ $client->client_type->value === 'company' ? 'fa-building' : 'fa-user' }} me-1"></i>
                    {{ $client->client_type->label() }}
                </span>
            </div>
            <div class="text-muted">
                @if($client->tax_id)
                <span class="font-monospace">{{ $client->tax_id }}</span>
                @unless($client->tax_id_complete)
                <span class="badge bg-warning text-dark ms-1">RFC incompleto</span>
                @endunless
                @else
                <span class="text-warning">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>Sin RFC registrado
                </span>
                @endif
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($client->phone)
        <a href="tel:{{ $client->phone }}" class="btn btn-outline-success">
            <i class="fa-solid fa-phone me-1"></i> Llamar
        </a>
        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $client->phone) }}"
            target="_blank" class="btn btn-outline-success">
            <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
        </a>
        @endif
        @if($client->email)
        <a href="mailto:{{ $client->email }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-envelope me-1"></i> Email
        </a>
        @endif
        <button class="btn btn-outline-secondary">
            <i class="fa-solid fa-pen me-1"></i> Editar
        </button>
    </div>
</div>

{{-- ─────────── Stats strip ─────────── --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-net h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-money-bill-trend-up me-1 text-primary"></i> Prima activa
                </div>
                <div class="stat-value money text-primary" style="font-size:1.5rem">
                    ${{ number_format($stats['active_premium'], 0) }}
                </div>
                <div class="small text-muted">MXN al año</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-comfortable h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-file-contract me-1 text-success"></i> Pólizas
                </div>
                <div class="stat-value text-success">{{ $stats['policies_active'] }}</div>
                <div class="small text-muted">
                    {{ $stats['policies_total'] }} históricas en total
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-upcoming h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-clock-rotate-left me-1 text-info"></i> Cliente desde
                </div>
                @if($stats['oldest_policy'])
                <div class="stat-value text-info" style="font-size:1.25rem">
                    {{ \Carbon\Carbon::parse($stats['oldest_policy'])->isoFormat('MMM YYYY') }}
                </div>
                <div class="small text-muted">
                    {{ \Carbon\Carbon::parse($stats['oldest_policy'])->diffForHumans(now(), true) }}
                </div>
                @else
                <div class="stat-value text-muted" style="font-size:1.25rem">—</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        @if($stats['overdue_count'] > 0)
        <div class="card stat-card stat-overdue h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-triangle-exclamation me-1 text-danger"></i> Pagos vencidos
                </div>
                <div class="stat-value text-danger">{{ $stats['overdue_count'] }}</div>
                <div class="small text-muted">Requieren contacto</div>
            </div>
        </div>
        @else
        <div class="card stat-card stat-comfortable h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-circle-check me-1 text-success"></i> Próximo pago
                </div>
                @if($stats['next_due_date'])
                <div class="stat-value text-success" style="font-size:1.25rem">
                    {{ $stats['next_due_date']->isoFormat('D MMM') }}
                </div>
                <div class="small text-muted">
                    {{ $stats['next_due_date']->isoFormat('YYYY') }}
                </div>
                @else
                <div class="stat-value text-muted" style="font-size:1.25rem">Al día</div>
                <div class="small text-muted">Sin pendientes</div>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>

{{-- ─────────── Two columns ─────────── --}}
<div class="row g-4">

    {{-- LEFT: contact & address --}}
    <div class="col-lg-4">

        <div class="card mb-4">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-address-card me-2 text-primary"></i>
                    Datos de contacto
                </h2>
            </div>
            <div class="card-body">
                <dl class="row small mb-0">
                    @if($client->phone)
                    <dt class="col-4 text-muted fw-normal">Teléfono</dt>
                    <dd class="col-8 mb-2">
                        <a href="tel:{{ $client->phone }}" class="text-decoration-none">
                            {{ $client->phone }}
                        </a>
                    </dd>
                    @endif

                    @if($client->phone_alt)
                    <dt class="col-4 text-muted fw-normal">Alterno</dt>
                    <dd class="col-8 mb-2">
                        <a href="tel:{{ $client->phone_alt }}" class="text-decoration-none">
                            {{ $client->phone_alt }}
                        </a>
                    </dd>
                    @endif

                    @if($client->email)
                    <dt class="col-4 text-muted fw-normal">Email</dt>
                    <dd class="col-8 mb-2 text-break">
                        <a href="mailto:{{ $client->email }}" class="text-decoration-none">
                            {{ $client->email }}
                        </a>
                    </dd>
                    @endif

                    @if($client->birth_date)
                    <dt class="col-4 text-muted fw-normal">Nacimiento</dt>
                    <dd class="col-8 mb-2">
                        {{ $client->birth_date->isoFormat('D MMM YYYY') }}
                        <span class="text-muted">
                            ({{ $client->birth_date->age }} años)
                        </span>
                    </dd>
                    @endif

                    @if(!$client->phone && !$client->email && !$client->phone_alt)
                    <dd class="col-12 text-muted text-center mb-0 py-2">
                        Sin datos de contacto.
                        <a href="#" class="d-block mt-1">Agregar</a>
                    </dd>
                    @endif
                </dl>
            </div>
        </div>

        @if($client->address_line || $client->city || $client->state || $client->postal_code)
        <div class="card mb-4">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-location-dot me-2 text-primary"></i>
                    Dirección
                </h2>
            </div>
            <div class="card-body small">
                @if($client->address_line)
                <div>{{ $client->address_line }}</div>
                @endif
                @if($client->city || $client->state)
                <div class="text-muted">
                    {{ $client->city }}@if($client->city && $client->state), @endif{{ $client->state }}
                </div>
                @endif
                @if($client->postal_code)
                <div class="text-muted">C.P. {{ $client->postal_code }}</div>
                @endif
            </div>
        </div>
        @endif

        @if($client->notes)
        <div class="card mb-4">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-note-sticky me-2 text-primary"></i>
                    Notas
                </h2>
            </div>
            <div class="card-body small">
                {{ $client->notes }}
            </div>
        </div>
        @endif

        <a href="{{ route('polizas.create') }}" class="btn btn-primary w-100">
            <i class="fa-solid fa-plus me-1"></i> Nueva póliza
        </a>
    </div>

    {{-- RIGHT: policies --}}
    <div class="col-lg-8">

        <div class="card">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-folder-open me-2 text-primary"></i>
                    Pólizas
                    <span class="badge bg-light text-dark ms-1">{{ $client->policies->count() }}</span>
                </h2>
            </div>

            @if($client->policies->isEmpty())
            <div class="card-body text-center py-5 text-muted">
                <i class="fa-solid fa-folder-open fs-1 d-block mb-2 opacity-50"></i>
                Este cliente no tiene pólizas registradas.
                <a href="{{ route('polizas.create') }}" class="d-block mt-2">Cargar la primera</a>
            </div>
            @else
            <div class="list-group list-group-flush">
                @foreach($client->policies as $policy)
                <a href="{{ route('polizas.show', $policy) }}"
                    class="list-group-item list-group-item-action px-3 py-3 text-decoration-none">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="d-flex flex-grow-1 me-3">
                            <i class="fa-solid {{ $policy->policy_type->icon() }} fs-4 text-primary me-3 mt-1"></i>
                            <div class="flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-semibold">{{ $policy->policy_type->label() }}</span>
                                    <span class="badge {{ $policy->status->badgeClass() }}">
                                        {{ $policy->status->label() }}
                                    </span>
                                    @if($policy->urgency->key === 'overdue')
                                    <span class="badge {{ $policy->urgency->badgeClass }}">
                                        <i class="fa-solid {{ $policy->urgency->icon }} me-1"></i>
                                        {{ $policy->urgency->label }}
                                    </span>
                                    @endif
                                </div>
                                <div class="small text-muted">
                                    <span class="font-monospace">{{ $policy->policy_number }}</span>
                                    · {{ $policy->insuranceCompany->short_name ?? $policy->insuranceCompany->name }}
                                    · Vigencia
                                    {{ $policy->start_date->isoFormat('MMM YYYY') }}
                                    →
                                    {{ $policy->end_date->isoFormat('MMM YYYY') }}
                                </div>
                                @if($policy->nextPayment)
                                <div class="small mt-1">
                                    <i class="fa-solid {{ $policy->urgency->icon }} me-1
                                                        @if($policy->urgency->key === 'overdue' || $policy->urgency->key === 'critical') text-danger
                                                        @elseif($policy->urgency->key === 'soon') text-warning
                                                        @else text-muted @endif"></i>
                                    Próximo pago:
                                    <strong>${{ number_format($policy->nextPayment->amount_due, 2) }}</strong>
                                    el {{ $policy->nextPayment->due_date->isoFormat('D MMM YYYY') }}
                                </div>
                                @endif
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="money fw-semibold">
                                ${{ number_format($policy->total_premium, 2) }}
                            </div>
                            <div class="small text-muted">
                                {{ $policy->payment_period->label() }}
                            </div>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>

@endsection
{{-- resources/views/polizas/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Pólizas — Seguros App')

@section('content')

{{-- Page header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h1 class="h3 mb-1 fw-semibold">Pólizas</h1>
        <p class="text-muted mb-0">
            Ordenadas por urgencia de cobro · Actualizado {{ now()->isoFormat('D [de] MMMM, HH:mm') }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="#" class="btn btn-outline-secondary">
            <i class="fa-solid fa-file-export me-1"></i> Exportar
        </a>
        <a href="{{ route('polizas.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Cargar póliza
        </a>
    </div>
</div>

{{-- Summary stat cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('polizas.index', ['urgency' => 'overdue']) }}" class="text-decoration-none text-reset">
            <div class="card stat-card stat-overdue h-100">
                <div class="card-body">
                    <div class="stat-label"><i class="fa-solid fa-triangle-exclamation me-1 text-danger"></i> Vencidos</div>
                    <div class="stat-value text-danger">{{ $summary['overdue'] }}</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('polizas.index', ['urgency' => 'critical']) }}" class="text-decoration-none text-reset">
            <div class="card stat-card stat-critical h-100">
                <div class="card-body">
                    <div class="stat-label"><i class="fa-solid fa-bell me-1" style="color:#fd7e14"></i> Crítico (0–3 d)</div>
                    <div class="stat-value" style="color:#fd7e14">{{ $summary['critical'] }}</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('polizas.index', ['urgency' => 'soon']) }}" class="text-decoration-none text-reset">
            <div class="card stat-card stat-soon h-100">
                <div class="card-body">
                    <div class="stat-label"><i class="fa-solid fa-clock me-1 text-warning"></i> Pronto (4–7 d)</div>
                    <div class="stat-value text-warning">{{ $summary['soon'] }}</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('polizas.index', ['urgency' => 'upcoming']) }}" class="text-decoration-none text-reset">
            <div class="card stat-card stat-upcoming h-100">
                <div class="card-body">
                    <div class="stat-label"><i class="fa-solid fa-calendar-day me-1 text-info"></i> Próximo (8–15 d)</div>
                    <div class="stat-value text-info">{{ $summary['upcoming'] }}</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('polizas.index', ['urgency' => 'comfortable']) }}" class="text-decoration-none text-reset">
            <div class="card stat-card stat-comfortable h-100">
                <div class="card-body">
                    <div class="stat-label"><i class="fa-solid fa-calendar-check me-1 text-success"></i> Holgado (15+ d)</div>
                    <div class="stat-value text-success">{{ $summary['comfortable'] }}</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ route('polizas.index') }}" class="text-decoration-none text-reset">
            <div class="card stat-card stat-total h-100">
                <div class="card-body">
                    <div class="stat-label"><i class="fa-solid fa-coins me-1 text-secondary"></i> Por cobrar</div>
                    <div class="stat-value money" style="font-size:1.5rem">
                        ${{ number_format($summary['total_due'], 0) }}
                    </div>
                    <div class="small text-muted mt-1">{{ $summary['total'] }} pólizas activas</div>
                </div>
            </div>
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('polizas.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="search" class="form-label small text-muted mb-1">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text"
                        class="form-control"
                        id="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Cliente, RFC o número de póliza">
                </div>
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small text-muted mb-1">Estado</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Todos</option>
                    @foreach($statusOptions as $opt)
                    <option value="{{ $opt->value }}" @selected($filters['status']===$opt->value)>
                        {{ $opt->label() }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="urgency" class="form-label small text-muted mb-1">Urgencia</label>
                <select class="form-select" id="urgency" name="urgency">
                    <option value="">Todas</option>
                    <option value="overdue" @selected($filters['urgency']==='overdue' )>Vencidos</option>
                    <option value="critical" @selected($filters['urgency']==='critical' )>Crítico (0–3 d)</option>
                    <option value="soon" @selected($filters['urgency']==='soon' )>Pronto (4–7 d)</option>
                    <option value="upcoming" @selected($filters['urgency']==='upcoming' )>Próximo (8–15 d)</option>
                    <option value="comfortable" @selected($filters['urgency']==='comfortable' )>Holgado (15+ d)</option>
                    <option value="none" @selected($filters['urgency']==='none' )>Sin pagos pendientes</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-dark">
                    <i class="fa-solid fa-filter"></i>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Policy table --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="ps-4" style="width: 220px;">Próximo pago</th>
                    <th>Cliente</th>
                    <th>Póliza</th>
                    <th>Aseguradora</th>
                    <th class="text-end">Monto</th>
                    <th>Frecuencia</th>
                    <th class="text-center">Estado</th>
                    <th class="text-end pe-4" style="width: 140px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($policies as $policy)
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
                            {{ $policy->pending_payments_count }} pago{{ $policy->pending_payments_count === 1 ? '' : 's' }} pendiente{{ $policy->pending_payments_count === 1 ? '' : 's' }}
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
                        @endif
                        @if($policy->client->phone)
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
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fa-solid fa-folder-open fs-1 d-block mb-2 opacity-50"></i>
                        @if($filters['search'] || $filters['status'] || $filters['urgency'])
                        No se encontraron pólizas con los filtros aplicados.
                        <a href="{{ route('polizas.index') }}" class="d-block mt-2">Limpiar filtros</a>
                        @else
                        Aún no hay pólizas cargadas.
                        <a href="#" class="d-block mt-2">Cargar la primera</a>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
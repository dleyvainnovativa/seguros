{{-- resources/views/clientes/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Clientes — Insurance Manager')

@section('content')

{{-- Page header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h1 class="h3 mb-1 fw-semibold">Clientes</h1>
        <p class="text-muted mb-0">
            Tu cartera completa ·
            {{ $summary['total'] }} {{ $summary['total'] === 1 ? 'cliente' : 'clientes' }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <!-- <a href="#" class="btn btn-outline-secondary">
            <i class="fa-solid fa-file-export me-1"></i> Exportar
        </a> -->
        <a href="{{ route('polizas.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-user-plus me-1"></i> Nuevo cliente
        </a>
    </div>
</div>

{{-- ─────────── Summary cards ─────────── --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-upcoming h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-users me-1 text-info"></i> Total
                </div>
                <div class="stat-value">{{ $summary['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-comfortable h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-user me-1 text-success"></i> Personas físicas
                </div>
                <div class="stat-value text-success">{{ $summary['individual'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-net h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-building me-1 text-primary"></i> Empresas
                </div>
                <div class="stat-value text-primary">{{ $summary['company'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('clientes.index', ['rfc_status' => 'incomplete']) }}" class="text-decoration-none text-reset">
            <div class="card stat-card stat-critical h-100">
                <div class="card-body">
                    <div class="stat-label">
                        <i class="fa-solid fa-triangle-exclamation me-1" style="color:#ea580c"></i> RFC incompleto
                    </div>
                    <div class="stat-value" style="color:#ea580c">{{ $summary['incomplete_rfc'] }}</div>
                </div>
            </div>
        </a>
    </div>
</div>

{{-- ─────────── Filters ─────────── --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('clientes.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="search" class="form-label small text-muted mb-1">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" class="form-control" id="search" name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Nombre, RFC, email o teléfono">
                </div>
            </div>
            <div class="col-md-3">
                <label for="type" class="form-label small text-muted mb-1">Tipo</label>
                <select class="form-select" id="type" name="type">
                    <option value="">Todos</option>
                    <option value="individual" @selected($filters['type']==='individual' )>Persona física</option>
                    <option value="company" @selected($filters['type']==='company' )>Empresa</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="rfc_status" class="form-label small text-muted mb-1">RFC</label>
                <select class="form-select" id="rfc_status" name="rfc_status">
                    <option value="">Cualquiera</option>
                    <option value="complete" @selected($filters['rfc_status']==='complete' )>Completo</option>
                    <option value="incomplete" @selected($filters['rfc_status']==='incomplete' )>Incompleto</option>
                    <option value="missing" @selected($filters['rfc_status']==='missing' )>Sin RFC</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-dark">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ─────────── Client table — desktop ─────────── --}}
<div class="card d-none d-lg-block">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="ps-4">Cliente</th>
                    <th>Contacto</th>
                    <th class="text-center">Pólizas</th>
                    <th class="text-end">Prima activa</th>
                    <th>Última póliza</th>
                    <th class="text-end pe-4" style="width:50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                <tr class="row-clickable" data-href="{{ route('clientes.show', $client) }}">
                    {{-- Client name + avatar + RFC --}}
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <span class="client-avatar me-3
                                        {{ $client->client_type->value === 'company' ? 'client-avatar--company' : '' }}">
                                @if($client->client_type->value === 'company')
                                <i class="fa-solid fa-building"></i>
                                @else
                                {{ mb_strtoupper(mb_substr($client->full_name, 0, 1)) }}
                                @endif
                            </span>
                            <div>
                                <a href="{{ route('clientes.show', $client) }}" class="fw-semibold text-decoration-none">
                                    {{ $client->full_name }}
                                </a>
                                <div class="small text-muted">
                                    @if($client->tax_id)
                                    <span class="font-monospace">{{ $client->tax_id }}</span>
                                    @unless($client->tax_id_complete)
                                    <i class="fa-solid fa-triangle-exclamation text-warning ms-1"
                                        title="RFC incompleto"></i>
                                    @endunless
                                    @else
                                    <span class="text-warning">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>Sin RFC
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>

                    {{-- Contact info --}}
                    <td>
                        <div class="small">
                            @if($client->phone)
                            <div>
                                <i class="fa-solid fa-phone text-muted me-1" style="width:14px"></i>
                                <a href="tel:{{ $client->phone }}" class="text-decoration-none text-reset">
                                    {{ $client->phone }}
                                </a>
                            </div>
                            @endif
                            @if($client->email)
                            <div class="text-muted">
                                <i class="fa-solid fa-envelope text-muted me-1" style="width:14px"></i>
                                <a href="mailto:{{ $client->email }}" class="text-decoration-none text-reset">
                                    {{ Str::limit($client->email, 30) }}
                                </a>
                            </div>
                            @endif
                            @if(!$client->phone && !$client->email)
                            <span class="text-muted small">Sin contacto registrado</span>
                            @endif
                        </div>
                    </td>

                    {{-- Policy counts --}}
                    <td class="text-center">
                        <div class="fw-semibold">{{ $client->policies_count }}</div>
                        @if($client->active_policies_count > 0 && $client->active_policies_count !== $client->policies_count)
                        <div class="small text-success">{{ $client->active_policies_count }} activas</div>
                        @elseif($client->active_policies_count === 0 && $client->policies_count > 0)
                        <div class="small text-muted">Ninguna activa</div>
                        @endif
                    </td>

                    {{-- Active premium --}}
                    <td class="text-end">
                        @if($client->total_premium_sum)
                        <div class="money fw-semibold">
                            ${{ number_format($client->total_premium_sum, 2) }}
                        </div>
                        <div class="small text-muted">MXN</div>
                        @else
                        <span class="text-muted">—</span>
                        @endif
                    </td>

                    {{-- Last policy date --}}
                    <td>
                        @if($client->last_policy_at)
                        <div class="small">
                            {{ \Carbon\Carbon::parse($client->last_policy_at)->isoFormat('D MMM YYYY') }}
                        </div>
                        <div class="small text-muted">
                            {{ \Carbon\Carbon::parse($client->last_policy_at)->diffForHumans() }}
                        </div>
                        @else
                        <span class="text-muted">—</span>
                        @endif
                    </td>

                    {{-- Chevron — whole row clickable --}}
                    <td class="text-end pe-4">
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="fa-solid fa-users-slash fs-1 d-block mb-2 opacity-50"></i>
                        @if($filters['search'] || $filters['type'] || $filters['rfc_status'])
                        No se encontraron clientes con los filtros aplicados.
                        <a href="{{ route('clientes.index') }}" class="d-block mt-2">Limpiar filtros</a>
                        @else
                        Aún no hay clientes registrados.
                        <a href="{{ route('polizas.create') }}" class="d-block mt-2">
                            Cargar una póliza para crear el primero
                        </a>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($clients->hasPages())
    <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small text-muted">
            Mostrando {{ $clients->firstItem() }}–{{ $clients->lastItem() }}
            de {{ $clients->total() }}
        </div>
        {{ $clients->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- ─────────── Client list — mobile ─────────── --}}
<div class="d-lg-none">
    @forelse($clients as $client)
    @include('clientes.partials.client_card', ['client' => $client])
    @empty
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <i class="fa-solid fa-users-slash fs-1 d-block mb-2 opacity-50"></i>
            @if($filters['search'] || $filters['type'] || $filters['rfc_status'])
            No se encontraron clientes con los filtros aplicados.
            <a href="{{ route('clientes.index') }}" class="d-block mt-2">Limpiar filtros</a>
            @else
            Aún no hay clientes registrados.
            @endif
        </div>
    </div>
    @endforelse

    @if($clients->hasPages())
    <div class="d-flex flex-column align-items-center gap-2 mt-3">
        <div class="small text-muted">
            {{ $clients->firstItem() }}–{{ $clients->lastItem() }} de {{ $clients->total() }}
        </div>
        {{ $clients->onEachSide(0)->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
    document.querySelectorAll('tr.row-clickable').forEach((row) => {
        row.addEventListener('click', (e) => {
            if (e.target.closest('a, button')) return;
            if (window.getSelection().toString()) return;
            window.location = row.dataset.href;
        });
    });
</script>
@endpush
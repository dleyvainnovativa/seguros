{{-- resources/views/polizas/reports.blade.php --}}
@extends('layouts.app')

@section('title', 'Reportes — Insurance Manager')

@section('content')

{{-- Page header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h1 class="h3 mb-1 fw-semibold">Reportes</h1>
        <p class="text-muted mb-0">
            Resumen financiero de tu cartera
            @if($filters['insurance_company_id'])
            · Filtrado por aseguradora
            @endif
            @if($filters['search'])
            · Búsqueda activa
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <!-- <a href="#" class="btn btn-outline-secondary">
            <i class="fa-solid fa-file-export me-1"></i> Exportar
        </a> -->
    </div>
</div>

{{-- ───────── KPI cards ───────── --}}
<div class="row g-3 mb-4">

    {{-- Net premium --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-net h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-coins me-1 text-primary"></i>
                    Prima neta
                </div>
                <div class="stat-value money text-primary">
                    ${{ number_format($kpis['net_total'], 2) }}
                </div>
                <div class="small text-muted mt-1">
                    Base para cálculo de comisión
                </div>
            </div>
        </div>
    </div>

    {{-- Total premium --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-total h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-money-bill-trend-up me-1 text-dark"></i>
                    Prima total
                </div>
                <div class="stat-value money">
                    ${{ number_format($kpis['total_total'], 2) }}
                </div>
                <div class="small text-muted mt-1">
                    Lo que paga el cliente
                </div>
            </div>
        </div>
    </div>

    {{-- Commissions --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-comfortable h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-percent me-1 text-success"></i>
                    Comisiones estimadas
                </div>
                <div class="stat-value money text-success">
                    ${{ number_format($kpis['commissions'], 2) }}
                </div>
                <div class="small text-muted mt-1">
                    {{ number_format($kpis['commission_rate'] * 100, 0) }}% sobre prima neta
                </div>
            </div>
        </div>
    </div>

    {{-- Policy count --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card stat-upcoming h-100">
            <div class="card-body">
                <div class="stat-label">
                    <i class="fa-solid fa-file-contract me-1 text-info"></i>
                    Pólizas
                </div>
                <div class="stat-value">
                    {{ number_format($kpis['policy_count']) }}
                </div>
                <div class="small text-muted mt-1">
                    @if($kpis['policy_count'] > 0)
                    Promedio: ${{ number_format($kpis['total_total'] / $kpis['policy_count'], 0) }}
                    @else
                    Sin pólizas en este corte
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

{{-- ───────── Filters ───────── --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('reportes.index') }}" class="row g-3 align-items-end">

            <div class="col-md-6">
                <label for="search" class="form-label small text-muted mb-1">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text"
                        class="form-control"
                        id="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Número de póliza, nombre del cliente o RFC">
                </div>
            </div>

            <div class="col-md-4">
                <label for="insurance_company_id" class="form-label small text-muted mb-1">Aseguradora</label>
                <select class="form-select" id="insurance_company_id" name="insurance_company_id">
                    <option value="">Todas</option>
                    @foreach($insuranceCompanies as $company)
                    <option value="{{ $company->id }}"
                        @selected((string) $filters['insurance_company_id']===(string) $company->id)>
                        {{ $company->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="fa-solid fa-search me-1"></i> Filtrar
                </button>
                @if($filters['search'] || $filters['insurance_company_id'])
                <a href="{{ route('reportes.index') }}"
                    class="btn btn-outline-secondary"
                    title="Limpiar filtros">
                    <i class="fa-solid fa-xmark"></i>
                </a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- ───────── Policy table — desktop ───────── --}}
<div class="card d-none d-lg-block">
    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0">
            <i class="fa-solid fa-list me-2 text-primary"></i>
            Pólizas en el reporte
        </h2>
        <span class="small text-muted">
            {{ $policies->total() }} {{ $policies->total() === 1 ? 'resultado' : 'resultados' }}
        </span>
    </div>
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
                    <th class="text-end pe-4" style="width: 50px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($policies as $policy)
                @include('polizas.partials.policy_row', ['policy' => $policy])
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fa-solid fa-folder-open fs-1 d-block mb-2 opacity-50"></i>
                        @if($filters['search'] || $filters['insurance_company_id'])
                        No se encontraron pólizas con los filtros aplicados.
                        <a href="{{ route('reportes.index') }}" class="d-block mt-2">Limpiar filtros</a>
                        @else
                        Aún no hay pólizas cargadas.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($policies->hasPages())
    <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small text-muted">
            Mostrando {{ $policies->firstItem() }}–{{ $policies->lastItem() }}
            de {{ $policies->total() }}
        </div>
        {{ $policies->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- ───────── Policy list — mobile ───────── --}}
<div class="d-lg-none">
    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
        <h2 class="h6 mb-0">
            <i class="fa-solid fa-list me-2 text-primary"></i>
            Pólizas en el reporte
        </h2>
        <span class="small text-muted">
            {{ $policies->total() }} {{ $policies->total() === 1 ? 'resultado' : 'resultados' }}
        </span>
    </div>

    @forelse($policies as $policy)
    @include('polizas.partials.policy_card', ['policy' => $policy])
    @empty
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <i class="fa-solid fa-folder-open fs-1 d-block mb-2 opacity-50"></i>
            @if($filters['search'] || $filters['insurance_company_id'])
            No se encontraron pólizas con los filtros aplicados.
            <a href="{{ route('reportes.index') }}" class="d-block mt-2">Limpiar filtros</a>
            @else
            Aún no hay pólizas cargadas.
            @endif
        </div>
    </div>
    @endforelse

    @if($policies->hasPages())
    <div class="d-flex flex-column align-items-center gap-2 mt-3">
        <div class="small text-muted">
            {{ $policies->firstItem() }}–{{ $policies->lastItem() }} de {{ $policies->total() }}
        </div>
        {{ $policies->onEachSide(0)->links('pagination::bootstrap-5') }}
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
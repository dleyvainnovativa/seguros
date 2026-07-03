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
        <form method="GET" action="{{ route('reportes.index') }}">
            <div class="row g-3 align-items-end">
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

                <div class="col-md-6">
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
            </div>

            {{-- Payment due-date filter: month picker OR custom range --}}
            <div class="row g-3 align-items-end mt-0" id="dateFilterRow"
                @if(!$filters['due_month'] && !$filters['due_from'] && !$filters['due_to']) style="display:none;" @endif>
                <div class="col-md-3">
                    <label for="due_month" class="form-label small text-muted mb-1">
                        <i class="fa-regular fa-calendar me-1"></i>Pagos en el mes
                    </label>
                    <input type="month" class="form-control" id="due_month" name="due_month"
                        value="{{ $filters['due_month'] }}">
                </div>
                <div class="col-md-1 text-center pb-2 d-none d-md-block">
                    <span class="text-muted small">o</span>
                </div>
                <div class="col-md-3">
                    <label for="due_from" class="form-label small text-muted mb-1">Desde</label>
                    <input type="date" class="form-control" id="due_from" name="due_from"
                        value="{{ $filters['due_from'] }}">
                </div>
                <div class="col-md-3">
                    <label for="due_to" class="form-label small text-muted mb-1">Hasta</label>
                    <input type="date" class="form-control" id="due_to" name="due_to"
                        value="{{ $filters['due_to'] }}">
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-filter me-1"></i> Filtrar
                </button>
                <button type="button" class="btn btn-outline-secondary" id="toggleDateFilter">
                    <i class="fa-regular fa-calendar me-1"></i>
                    <span id="toggleDateFilterLabel">
                        {{ ($filters['due_month'] || $filters['due_from'] || $filters['due_to']) ? 'Ocultar fechas' : 'Filtrar por fecha de pago' }}
                    </span>
                </button>
                @if($filters['search'] || $filters['insurance_company_id'] || $filters['due_month'] || $filters['due_from'] || $filters['due_to'])
                <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-xmark me-1"></i> Limpiar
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

    (function() {
        const toggle = document.getElementById('toggleDateFilter');
        const row = document.getElementById('dateFilterRow');
        const label = document.getElementById('toggleDateFilterLabel');
        const monthEl = document.getElementById('due_month');
        const fromEl = document.getElementById('due_from');
        const toEl = document.getElementById('due_to');

        if (toggle) {
            toggle.addEventListener('click', () => {
                const hidden = row.style.display === 'none';
                row.style.display = hidden ? '' : 'none';
                label.textContent = hidden ? 'Ocultar fechas' : 'Filtrar por fecha de pago';
            });
        }
        if (monthEl) {
            monthEl.addEventListener('input', () => {
                if (monthEl.value) {
                    fromEl.value = '';
                    toEl.value = '';
                }
            });
        }
        [fromEl, toEl].forEach(el => el && el.addEventListener('input', () => {
            if (fromEl.value || toEl.value) {
                monthEl.value = '';
            }
        }));
    })();
</script>
@endpush
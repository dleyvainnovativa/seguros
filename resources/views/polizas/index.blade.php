{{-- resources/views/polizas/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Pólizas — Insurance Manager')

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
        <!-- <a href="#" class="btn btn-outline-secondary">
            <i class="fa-solid fa-file-export me-1"></i> Exportar
        </a> -->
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
            <div class="col-md-3">
                <label for="payment_period" class="form-label small text-muted mb-1">Periodicidad</label>
                <select class="form-select" id="payment_period" name="payment_period">
                    <option value="">Todas</option>
                    @foreach($paymentPeriods as $period)
                    <option value="{{ $period->value }}"
                        @selected($filters['payment_period']===$period->value)>
                        {{ $period->label() }}
                    </option>
                    @endforeach
                </select>
            </div>
            {{-- Keep urgency in the query string when set by a summary-card click --}}
            @if($filters['urgency'])
            <input type="hidden" name="urgency" value="{{ $filters['urgency'] }}">
            @endif
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-dark">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Policy table — desktop --}}
<div class="card d-none d-lg-block">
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
                        @if($filters['search'] || $filters['insurance_company_id'] || $filters['payment_period'] || $filters['urgency'])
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

{{-- Policy list — mobile --}}
<div class="d-lg-none">
    @forelse($policies as $policy)
    @include('polizas.partials.policy_card', ['policy' => $policy])
    @empty
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <i class="fa-solid fa-folder-open fs-1 d-block mb-2 opacity-50"></i>
            @if($filters['search'] || $filters['insurance_company_id'] || $filters['payment_period'] || $filters['urgency'])
            No se encontraron pólizas con los filtros aplicados.
            <a href="{{ route('polizas.index') }}" class="d-block mt-2">Limpiar filtros</a>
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
    // Clickable table rows — navigate to data-href on click, but not when
    // the user is selecting text or clicked a real link/button inside.
    document.querySelectorAll('tr.row-clickable').forEach((row) => {
        row.addEventListener('click', (e) => {
            if (e.target.closest('a, button')) return;
            if (window.getSelection().toString()) return;
            window.location = row.dataset.href;
        });
    });
</script>
@endpush
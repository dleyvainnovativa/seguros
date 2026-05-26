{{-- resources/views/polizas/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Editar ' . $policy->policy_number . ' — Insurance Manager')

@section('content')

<nav aria-label="breadcrumb" class="mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('polizas.index') }}" class="text-decoration-none">
                <i class="fa-solid fa-arrow-left me-1"></i> Pólizas
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('polizas.show', $policy) }}" class="text-decoration-none">
                {{ $policy->policy_number }}
            </a>
        </li>
        <li class="breadcrumb-item active">Editar</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-3">
    <div>
        <h1 class="h3 mb-1 fw-semibold">Editar póliza</h1>
        <p class="text-muted mb-0">
            {{ $policy->policy_number }} ·
            {{ $policy->insuranceCompany->name }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('polizas.show', $policy) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-xmark me-1"></i> Cancelar
        </a>
        <button type="submit" form="editForm" class="btn btn-primary">
            <i class="fa-solid fa-check me-1"></i> Guardar cambios
        </button>
    </div>
</div>

{{-- Validation errors --}}
@if($errors->any())
<div class="alert alert-danger mb-4">
    <strong><i class="fa-solid fa-circle-exclamation me-1"></i> Revisa los siguientes campos:</strong>
    <ul class="mb-0 mt-2 small">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<form id="editForm" method="POST" action="{{ route('polizas.update', $policy) }}" novalidate>
    @csrf
    @method('PATCH')

    <div class="row g-4">

        {{-- ─────────────  CLIENT  ───────────── --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <h2 class="h6 mb-0">
                        <i class="fa-solid fa-user me-2 text-primary"></i>
                        Cliente
                    </h2>
                </div>
                <div class="card-body">

                    <div class="mb-3">
                        <label class="form-label">Tipo de cliente</label>
                        <select name="client[client_type]" class="form-select" required>
                            @foreach($clientTypes as $type)
                            <option value="{{ $type->value }}"
                                @selected(old('client.client_type', $policy->client->client_type->value) === $type->value)>
                                {{ $type->label() }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nombre completo / Razón social</label>
                        <input type="text"
                            name="client[full_name]"
                            class="form-control @error('client.full_name') is-invalid @enderror"
                            value="{{ old('client.full_name', $policy->client->full_name) }}"
                            required>
                        @error('client.full_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-8">
                            <label class="form-label d-flex align-items-center">
                                RFC
                                @if($policy->client->tax_id && !$policy->client->tax_id_complete)
                                <span class="badge bg-warning ms-2 small">Incompleto</span>
                                @endif
                            </label>
                            <input type="text"
                                name="client[tax_id]"
                                id="taxIdInput"
                                class="form-control font-monospace @error('client.tax_id') is-invalid @enderror"
                                value="{{ old('client.tax_id', $policy->client->tax_id) }}"
                                maxlength="13"
                                style="text-transform: uppercase"
                                placeholder="XXXX000000XXX">
                            @error('client.tax_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text" id="taxIdHint">
                                13 caracteres (individual) o 12 (moral)
                            </div>
                        </div>
                        <div class="col-sm-4 d-flex align-items-end pb-1">
                            <div class="form-check">
                                <input class="form-check-input"
                                    type="checkbox"
                                    name="client[tax_id_complete]"
                                    id="taxIdComplete"
                                    value="1"
                                    @checked(old('client.tax_id_complete', $policy->client->tax_id_complete))>
                                <label class="form-check-label small" for="taxIdComplete">
                                    RFC completo
                                </label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="row g-2">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text"
                                name="client[phone]"
                                class="form-control"
                                value="{{ old('client.phone', $policy->client->phone) }}"
                                placeholder="229 123 4567">
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">Teléfono alterno <span class="text-muted">(opcional)</span></label>
                            <input type="text"
                                name="client[phone_alt]"
                                class="form-control"
                                value="{{ old('client.phone_alt', $policy->client->phone_alt) }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email"
                            name="client[email]"
                            class="form-control @error('client.email') is-invalid @enderror"
                            value="{{ old('client.email', $policy->client->email) }}">
                        @error('client.email')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <input type="text"
                            name="client[address_line]"
                            class="form-control"
                            value="{{ old('client.address_line', $policy->client->address_line) }}">
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-5 mb-3">
                            <label class="form-label">Ciudad</label>
                            <input type="text"
                                name="client[city]"
                                class="form-control"
                                value="{{ old('client.city', $policy->client->city) }}">
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label class="form-label">Estado</label>
                            <input type="text"
                                name="client[state]"
                                class="form-control"
                                value="{{ old('client.state', $policy->client->state) }}">
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label class="form-label">C.P.</label>
                            <input type="text"
                                name="client[postal_code]"
                                class="form-control"
                                value="{{ old('client.postal_code', $policy->client->postal_code) }}"
                                maxlength="10">
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- ─────────────  POLICY  ───────────── --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <h2 class="h6 mb-0">
                        <i class="fa-solid fa-file-contract me-2 text-primary"></i>
                        Datos de la póliza
                    </h2>
                </div>
                <div class="card-body">

                    <div class="alert alert-info small mb-3">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        El número de póliza <strong class="font-monospace">{{ $policy->policy_number }}</strong> no se puede cambiar.
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-7 mb-3">
                            <label class="form-label">Aseguradora</label>
                            <select name="policy[insurance_company_id]" class="form-select" required>
                                @foreach($insuranceCompanies as $company)
                                <option value="{{ $company->id }}"
                                    @selected(old('policy.insurance_company_id', $policy->insurance_company_id) == $company->id)>
                                    {{ $company->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-5 mb-3">
                            <label class="form-label">Tipo</label>
                            <select name="policy[policy_type]" class="form-select" required>
                                @foreach($policyTypes as $type)
                                <option value="{{ $type->value }}"
                                    @selected(old('policy.policy_type', $policy->policy_type->value) === $type->value)>
                                    {{ $type->label() }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Estado</label>
                        <select name="policy[status]" class="form-select" required>
                            @foreach($policyStatuses as $status)
                            <option value="{{ $status->value }}"
                                @selected(old('policy.status', $policy->status->value) === $status->value)>
                                {{ $status->label() }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">
                                <i class="fa-solid fa-calendar me-1 text-muted"></i> Inicio
                            </label>
                            <input type="date"
                                name="policy[start_date]"
                                data-schedule-field
                                class="form-control @error('policy.start_date') is-invalid @enderror"
                                value="{{ old('policy.start_date', $policy->start_date->toDateString()) }}"
                                required>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">
                                <i class="fa-solid fa-calendar-xmark me-1 text-muted"></i> Vencimiento
                            </label>
                            <input type="date"
                                name="policy[end_date]"
                                data-schedule-field
                                class="form-control @error('policy.end_date') is-invalid @enderror"
                                value="{{ old('policy.end_date', $policy->end_date->toDateString()) }}"
                                required>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="row g-2">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">Prima neta</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number"
                                    name="policy[net_premium]"
                                    step="0.01"
                                    min="0"
                                    class="form-control money"
                                    value="{{ old('policy.net_premium', $policy->net_premium) }}"
                                    required>
                            </div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">Prima total</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number"
                                    name="policy[total_premium]"
                                    data-schedule-field
                                    step="0.01"
                                    min="0"
                                    class="form-control money"
                                    value="{{ old('policy.total_premium', $policy->total_premium) }}"
                                    required>
                                <input type="hidden" name="policy[currency]" value="{{ $policy->currency }}">
                                <span class="input-group-text">{{ $policy->currency }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">Frecuencia</label>
                            <select name="policy[payment_period]"
                                data-schedule-field
                                class="form-select"
                                required>
                                @foreach($paymentPeriods as $period)
                                <option value="{{ $period->value }}"
                                    @selected(old('policy.payment_period', $policy->payment_period->value) === $period->value)>
                                    {{ $period->label() }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label">No. de pagos</label>
                            <input type="number"
                                name="policy[installments_total]"
                                data-schedule-field
                                class="form-control"
                                min="1"
                                max="120"
                                value="{{ old('policy.installments_total', $policy->installments_total) }}"
                                required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tipo de cobro</label>
                        <div class="row g-2">
                            @foreach($paymentTypes as $tp)
                            <div class="col-sm-6">
                                <label class="form-check-card">
                                    <input type="radio"
                                        name="policy[tipo_pago]"
                                        value="{{ $tp->value }}"
                                        @checked(old('policy.tipo_pago', $policy->tipo_pago->value) === $tp->value)
                                    required>
                                    <div class="form-check-card__body">
                                        <i class="fa-solid {{ $tp->icon() }} me-1"></i>
                                        <strong>{{ $tp->label() }}</strong>
                                        <div class="small text-muted">{{ $tp->description() }}</div>
                                    </div>
                                </label>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Notas internas</label>
                        <textarea name="policy[notes]"
                            class="form-control"
                            rows="3"
                            placeholder="Observaciones, recordatorios, contexto…">{{ old('policy.notes', $policy->notes) }}</textarea>
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- ─────────────  SCHEDULE REBUILD ZONE  ───────────── --}}
    <div class="card mt-4 border-warning" id="rebuildZone" style="display: none;">
        <div class="card-header bg-warning-subtle border-warning">
            <h2 class="h6 mb-0 text-warning-emphasis">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                Has modificado campos que afectan el calendario de pagos
            </h2>
        </div>
        <div class="card-body">
            <p class="small mb-3">
                Cambiar fechas, prima total, frecuencia o número de pagos genera un calendario diferente.
                Si decides regenerarlo, los pagos <strong>ya cobrados se conservan intactos</strong>;
                solo se reemplazan los pendientes.
            </p>

            <div class="bg-light rounded p-3 mb-3 small">
                <strong>Resumen actual:</strong>
                <div class="row mt-2">
                    <div class="col-sm-4">
                        <div class="text-muted">Total cobrado</div>
                        <div class="money fw-semibold text-success">${{ number_format($collectedTotal, 2) }}</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Pagos pendientes</div>
                        <div class="fw-semibold">{{ $policy->payments->where('amount_paid', 0)->count() }}</div>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted">Pagos protegidos</div>
                        <div class="fw-semibold">{{ $policy->payments->where('amount_paid', '>', 0)->count() }}</div>
                    </div>
                </div>
            </div>

            <div class="form-check">
                <input class="form-check-input"
                    type="checkbox"
                    name="rebuild_schedule"
                    id="rebuildSchedule"
                    value="1">
                <label class="form-check-label" for="rebuildSchedule">
                    <strong>Sí, regenerar el calendario de pagos</strong>
                    <div class="small text-muted">
                        Si no marcas esta casilla, los datos se guardarán pero el calendario actual quedará desactualizado.
                    </div>
                </label>
            </div>
        </div>
    </div>

    {{-- Sticky bottom action bar for long forms --}}
    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
        <a href="{{ route('polizas.show', $policy) }}" class="btn btn-outline-secondary">
            Cancelar
        </a>
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-check me-1"></i> Guardar cambios
        </button>
    </div>
</form>

@endsection

@push('scripts')
<script>
    (function() {
        // ── Show the "rebuild schedule" zone whenever a schedule-affecting
        //    field changes from its initial value.
        const fields = document.querySelectorAll('[data-schedule-field]');
        const rebuildZone = document.getElementById('rebuildZone');
        const initial = new Map();
        fields.forEach(el => initial.set(el.name, el.value));

        function checkChanges() {
            let changed = false;
            fields.forEach(el => {
                if (el.value !== initial.get(el.name)) changed = true;
            });
            rebuildZone.style.display = changed ? '' : 'none';
            if (!changed) {
                document.getElementById('rebuildSchedule').checked = false;
            }
        }

        fields.forEach(el => {
            el.addEventListener('change', checkChanges);
            el.addEventListener('input', checkChanges);
        });

        // ── Auto-uppercase the RFC and toggle the "complete" checkbox based on length.
        const taxId = document.getElementById('taxIdInput');
        const taxComplete = document.getElementById('taxIdComplete');
        const taxHint = document.getElementById('taxIdHint');

        function checkRfc() {
            const v = taxId.value.toUpperCase().replace(/\s/g, '');
            taxId.value = v;
            const len = v.length;
            if (len === 12 || len === 13) {
                taxComplete.checked = true;
                taxHint.innerHTML = '<span class="text-success"><i class="fa-solid fa-check me-1"></i>RFC completo (' + len + ' caracteres)</span>';
            } else if (len === 0) {
                taxComplete.checked = false;
                taxHint.textContent = '13 caracteres (individual) o 12 (moral)';
            } else {
                taxComplete.checked = false;
                taxHint.innerHTML = '<span class="text-warning">Incompleto (' + len + ' / 13 caracteres)</span>';
            }
        }
        taxId.addEventListener('input', checkRfc);
    })();
</script>
@endpush
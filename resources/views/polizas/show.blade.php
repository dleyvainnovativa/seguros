{{-- resources/views/polizas/show.blade.php --}}
@extends('layouts.app')

@section('title', $policy->policy_number . ' — ' . $policy->client->full_name)

@section('content')

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
    <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
</div>
@endif

{{-- Breadcrumb + page header --}}
<nav aria-label="breadcrumb" class="mb-2">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('polizas.index') }}" class="text-decoration-none">
                <i class="fa-solid fa-arrow-left me-1"></i> Pólizas
            </a>
        </li>
        <li class="breadcrumb-item active">{{ $policy->policy_number }}</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <i class="fa-solid {{ $policy->policy_type->icon() }} fs-3 text-primary"></i>
            <h1 class="h3 mb-0 fw-semibold">{{ $policy->policy_number }}</h1>
            <span class="badge {{ $policy->status->badgeClass() }} fs-6">
                {{ $policy->status->label() }}
            </span>
        </div>
        <p class="text-muted mb-0">
            {{ $policy->insuranceCompany->name }} ·
            {{ $policy->policy_type->label() }} ·
            {{ $policy->payment_period->label() }}
            @if(isset($policy->tipo_pago))
            ·
            <span class="badge {{ $policy->tipo_pago->badgeClass() }} ms-1">
                <i class="fa-solid {{ $policy->tipo_pago->icon() }} me-1"></i>
                {{ $policy->tipo_pago->label() }}
            </span>
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('polizas.edit', $policy) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-pen me-1"></i> Editar
        </a>
        <button class="btn btn-outline-secondary">
            <i class="fa-solid fa-print me-1"></i> Imprimir
        </button>
        @if($nextPayment && !$policy->isDomiciliado())
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#registerPaymentModal">
            <i class="fa-solid fa-money-bill-wave me-1"></i> Registrar pago
        </button>
        @endif
    </div>
</div>

{{-- Extraction needs-review banner --}}
@if($policy->extraction_status === \App\Enums\ExtractionStatus::NeedsReview)
<div class="alert alert-warning d-flex align-items-center mb-4">
    <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
    <div class="flex-grow-1">
        <strong>Esta póliza requiere revisión.</strong>
        Los datos fueron extraídos automáticamente pero hay valores que necesitan confirmarse.
        @if(!($policy->client->tax_id_complete ?? true))
        El RFC del cliente está incompleto.
        @endif
    </div>
    <button class="btn btn-warning btn-sm">Revisar ahora</button>
</div>
@endif

<div class="row g-4">

    {{-- LEFT COLUMN: payments + items --}}
    <div class="col-lg-8">

        {{-- Payment progress card --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <h2 class="h5 mb-0">
                        <i class="fa-solid fa-chart-line me-2 text-primary"></i>
                        Avance de pagos
                    </h2>
                    <span class="text-muted small">
                        {{ $stats['paid_count'] }} de {{ $stats['total_count'] }} pagados
                    </span>
                </div>
                <div class="progress mb-3" style="height: 12px;">
                    <div class="progress-bar bg-success"
                        role="progressbar"
                        style="width: {{ $stats['progress_pct'] }}%"
                        aria-valuenow="{{ $stats['progress_pct'] }}"
                        aria-valuemin="0"
                        aria-valuemax="100">
                    </div>
                </div>
                <div class="row g-3 text-center">
                    <div class="col-4">
                        <div class="small text-muted text-uppercase" style="letter-spacing:.05em">Cobrado</div>
                        <div class="h5 mb-0 money text-success">${{ number_format($stats['total_paid'], 2) }}</div>
                    </div>
                    <div class="col-4 border-start border-end">
                        <div class="small text-muted text-uppercase" style="letter-spacing:.05em">Pendiente</div>
                        <div class="h5 mb-0 money text-warning">${{ number_format($stats['remaining'], 2) }}</div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted text-uppercase" style="letter-spacing:.05em">Total</div>
                        <div class="h5 mb-0 money">${{ number_format($stats['total_due'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Payments table --}}
        <div class="card mb-4">
            <div class="card-header bg-white border-bottom">
                <h2 class="h5 mb-0">
                    <i class="fa-solid fa-calendar-days me-2 text-primary"></i>
                    Calendario de pagos
                </h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4" style="width:60px;">#</th>
                            <th>Vencimiento</th>
                            <th class="text-end">Monto</th>
                            <th class="text-end">Pagado</th>
                            <th class="text-center">Estado</th>
                            <th>Método</th>
                            <th class="text-end pe-4" style="width:120px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                        <tr class="{{ $payment->urgency->rowClass }}">
                            <td class="ps-4 fw-semibold text-muted">{{ $payment->installment_number }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="fa-solid {{ $payment->urgency->icon }} me-2
                                                @if($payment->urgency->key === 'overdue') text-danger
                                                @elseif($payment->urgency->key === 'critical') text-danger
                                                @elseif($payment->urgency->key === 'soon') text-warning
                                                @elseif($payment->urgency->key === 'paid') text-success
                                                @else text-muted @endif"></i>
                                    <div>
                                        <div>{{ $payment->due_date->isoFormat('D MMM YYYY') }}</div>
                                        @if($payment->paid_at)
                                        <div class="small text-success">
                                            Pagado {{ $payment->paid_at->isoFormat('D MMM') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-end money">${{ number_format($payment->amount_due, 2) }}</td>
                            <td class="text-end money">
                                @if($payment->amount_paid > 0)
                                <span class="text-success">${{ number_format($payment->amount_paid, 2) }}</span>
                                @else
                                <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $payment->status->badgeClass() }}">
                                    {{ $payment->status->label() }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                @if($payment->payment_method)
                                <i class="fa-solid {{ $payment->payment_method->icon() }} me-1"></i>
                                {{ $payment->payment_method->label() }}
                                @if($payment->reference)
                                <div class="small">Ref: {{ $payment->reference }}</div>
                                @endif
                                @else
                                —
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @if(!$policy->isDomiciliado() && in_array($payment->status, [\App\Enums\PaymentStatus::Pending, \App\Enums\PaymentStatus::Partial, \App\Enums\PaymentStatus::Overdue], true))
                                <button class="btn btn-sm btn-outline-success"
                                    title="Marcar como pagado"
                                    data-bs-toggle="modal"
                                    data-bs-target="#registerPaymentModal"
                                    data-payment-id="{{ $payment->id }}"
                                    data-amount="{{ $payment->remainingAmount() }}">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                @endif
                                <button class="btn btn-sm btn-outline-secondary" title="Más opciones">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Policy items (vehicles, beneficiaries, coverages, etc.) --}}
        @if($policy->items->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header bg-white border-bottom">
                <h2 class="h5 mb-0">
                    <i class="fa-solid fa-list-check me-2 text-primary"></i>
                    Conceptos amparados
                    <span class="badge bg-light text-dark ms-2">{{ $policy->items->count() }}</span>
                </h2>
            </div>
            <div class="card-body">
                @foreach($itemsByType as $type => $items)
                <h6 class="text-muted text-uppercase small mt-3 mb-2" style="letter-spacing:.05em">
                    <i class="fa-solid {{ $items->first()->item_type->icon() }} me-1"></i>
                    {{ $items->first()->item_type->label() }}{{ $items->count() > 1 ? 's' : '' }}
                    <span class="badge bg-light text-dark ms-1">{{ $items->count() }}</span>
                </h6>
                @foreach($items as $item)
                @include('polizas.partials.item', ['item' => $item])
                @endforeach
                @endforeach
            </div>
        </div>
        @endif

    </div>

    {{-- RIGHT COLUMN: client + meta + next action --}}
    <div class="col-lg-4">

        {{-- Renewal chain --}}
        @if($policy->renewsFrom || $policy->renewedBy)
        <div class="card mb-4 border-info">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-rotate me-2 text-info"></i>
                    Historial de renovación
                </h2>
            </div>
            <div class="list-group list-group-flush">
                @if($policy->renewsFrom)
                <a href="{{ route('polizas.show', $policy->renewsFrom) }}"
                    class="list-group-item list-group-item-action small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fa-solid fa-arrow-left me-1 text-muted"></i>
                            Periodo anterior
                        </span>
                        <span class="text-muted">
                            {{ $policy->renewsFrom->start_date->isoFormat('MMM YYYY') }}
                            – {{ $policy->renewsFrom->end_date->isoFormat('MMM YYYY') }}
                        </span>
                    </div>
                </a>
                @endif

                <div class="list-group-item small bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">
                            <i class="fa-solid fa-circle-dot me-1 text-info"></i>
                            Periodo actual
                        </span>
                        <span class="text-muted">
                            {{ $policy->start_date->isoFormat('MMM YYYY') }}
                            – {{ $policy->end_date->isoFormat('MMM YYYY') }}
                        </span>
                    </div>
                </div>

                @if($policy->renewedBy)
                <a href="{{ route('polizas.show', $policy->renewedBy) }}"
                    class="list-group-item list-group-item-action small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fa-solid fa-arrow-right me-1 text-success"></i>
                            Renovada en
                        </span>
                        <span class="text-muted">
                            {{ $policy->renewedBy->start_date->isoFormat('MMM YYYY') }}
                            – {{ $policy->renewedBy->end_date->isoFormat('MMM YYYY') }}
                        </span>
                    </div>
                </a>
                @endif
            </div>
        </div>
        @endif

        {{-- Next payment call-to-action --}}
        @if($nextPayment)
        @if($policy->isDomiciliado())
        {{-- Domiciliado: informational, no action buttons --}}
        <div class="card mb-4 border-info">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <i class="fa-solid fa-arrows-rotate fs-4 me-2 text-info"></i>
                    <div>
                        <div class="text-muted small text-uppercase" style="letter-spacing:.05em">Próximo cargo automático</div>
                        <div class="fw-semibold">
                            {{ $nextPayment->due_date->isoFormat('D [de] MMMM, YYYY') }}
                        </div>
                    </div>
                </div>
                <div class="money fs-3 fw-bold mb-2">
                    ${{ number_format($nextPayment->remainingAmount(), 2) }}
                    <span class="fs-6 text-muted">{{ $policy->currency }}</span>
                </div>
                <div class="alert alert-info small mb-0">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    La aseguradora cobrará este monto automáticamente. No requiere acción del agente.
                </div>
            </div>
        </div>
        @else
        {{-- Manual: full action card --}}
        <div class="card mb-4 border-{{ $nextPayment->urgency->key === 'overdue' || $nextPayment->urgency->key === 'critical' ? 'danger' : 'warning' }}">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <i class="fa-solid {{ $nextPayment->urgency->icon }} fs-4 me-2
                                    @if($nextPayment->urgency->key === 'overdue' || $nextPayment->urgency->key === 'critical') text-danger
                                    @elseif($nextPayment->urgency->key === 'soon') text-warning
                                    @else text-info @endif"></i>
                    <div>
                        <div class="text-muted small text-uppercase" style="letter-spacing:.05em">Próximo pago</div>
                        <div class="fw-semibold">
                            {{ $nextPayment->due_date->isoFormat('D [de] MMMM, YYYY') }}
                        </div>
                    </div>
                </div>
                <div class="money fs-3 fw-bold mb-2">
                    ${{ number_format($nextPayment->remainingAmount(), 2) }}
                    <span class="fs-6 text-muted">{{ $policy->currency }}</span>
                </div>
                <div class="d-grid gap-2">
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#registerPaymentModal">
                        <i class="fa-solid fa-check me-1"></i> Marcar como pagado
                    </button>
                    @if($policy->client->phone)
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="tel:{{ $policy->client->phone }}" class="btn btn-outline-success w-100">
                                <i class="fa-solid fa-phone me-1"></i> Llamar
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $policy->client->phone) }}"
                                target="_blank"
                                class="btn btn-outline-success w-100">
                                <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
        @else
        <div class="card mb-4 border-success">
            <div class="card-body text-center py-4">
                <i class="fa-solid fa-circle-check fs-1 text-success mb-2"></i>
                <div class="fw-semibold">Sin pagos pendientes</div>
                <div class="text-muted small">Esta póliza está al corriente.</div>
            </div>
        </div>
        @endif

        {{-- Client card --}}
        <div class="card mb-4">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-user me-2 text-primary"></i>
                    Cliente
                </h2>
            </div>
            <div class="card-body">
                <div class="fw-semibold mb-2">{{ $policy->client->full_name }}</div>

                <dl class="row small mb-0">
                    @if($policy->client->tax_id)
                    <dt class="col-4 text-muted fw-normal">RFC</dt>
                    <dd class="col-8 mb-2 font-monospace">
                        {{ $policy->client->tax_id }}
                        @unless($policy->client->tax_id_complete ?? true)
                        <i class="fa-solid fa-triangle-exclamation text-warning ms-1"
                            title="RFC incompleto — falta homoclave"></i>
                        @endunless
                    </dd>
                    @endif

                    <dt class="col-4 text-muted fw-normal">Tipo</dt>
                    <dd class="col-8 mb-2">{{ $policy->client->client_type->label() }}</dd>

                    @if($policy->client->phone)
                    <dt class="col-4 text-muted fw-normal">Teléfono</dt>
                    <dd class="col-8 mb-2">
                        <a href="tel:{{ $policy->client->phone }}" class="text-decoration-none">
                            {{ $policy->client->phone }}
                        </a>
                    </dd>
                    @endif

                    @if($policy->client->email)
                    <dt class="col-4 text-muted fw-normal">Email</dt>
                    <dd class="col-8 mb-2 text-break">
                        <a href="mailto:{{ $policy->client->email }}" class="text-decoration-none">
                            {{ $policy->client->email }}
                        </a>
                    </dd>
                    @endif

                    @if($policy->client->birth_date)
                    <dt class="col-4 text-muted fw-normal">Nacimiento</dt>
                    <dd class="col-8 mb-2">{{ $policy->client->birth_date->isoFormat('D MMM YYYY') }}</dd>
                    @endif

                    @if($policy->client->city)
                    <dt class="col-4 text-muted fw-normal">Ciudad</dt>
                    <dd class="col-8 mb-2">
                        {{ $policy->client->city }}@if($policy->client->state), {{ $policy->client->state }}@endif
                    </dd>
                    @endif
                </dl>

                <a href="#" class="btn btn-sm btn-outline-secondary w-100 mt-2">
                    <i class="fa-solid fa-user me-1"></i> Ver perfil completo
                </a>
            </div>
        </div>

        {{-- Policy meta --}}
        <div class="card mb-4">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-file-contract me-2 text-primary"></i>
                    Datos de la póliza
                </h2>
            </div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">Aseguradora</dt>
                    <dd class="col-7 mb-2">{{ $policy->insuranceCompany->name }}</dd>

                    <dt class="col-5 text-muted fw-normal">Tipo</dt>
                    <dd class="col-7 mb-2">
                        <i class="fa-solid {{ $policy->policy_type->icon() }} me-1"></i>
                        {{ $policy->policy_type->label() }}
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Vigencia</dt>
                    <dd class="col-7 mb-2">
                        {{ $policy->start_date->isoFormat('D MMM YYYY') }}<br>
                        <span class="text-muted">al {{ $policy->end_date->isoFormat('D MMM YYYY') }}</span>
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Prima neta</dt>
                    <dd class="col-7 mb-2 money">${{ number_format($policy->net_premium, 2) }}</dd>

                    <dt class="col-5 text-muted fw-normal">Prima total</dt>
                    <dd class="col-7 mb-2 money fw-semibold">${{ number_format($policy->total_premium, 2) }} {{ $policy->currency }}</dd>

                    <dt class="col-5 text-muted fw-normal">Frecuencia</dt>
                    <dd class="col-7 mb-2">{{ $policy->payment_period->label() }}</dd>

                    @if($policy->installment_amount)
                    <dt class="col-5 text-muted fw-normal">Por pago</dt>
                    <dd class="col-7 mb-2 money">${{ number_format($policy->installment_amount, 2) }}</dd>
                    @endif

                    @if($policy->notes)
                    <dt class="col-12 text-muted fw-normal mt-2">Notas</dt>
                    <dd class="col-12 small">{{ $policy->notes }}</dd>
                    @endif

                    @if($policy->source_filename)
                    <dt class="col-12 text-muted fw-normal mt-2">Archivo origen</dt>
                    <dd class="col-12 small font-monospace">{{ $policy->source_filename }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Days until policy expiry --}}
        @php
        $daysToExpire = (int) now()->startOfDay()->diffInDays($policy->end_date->startOfDay(), absolute: false);
        @endphp
        @if($daysToExpire <= 60 && $daysToExpire>= 0 && $policy->status === \App\Enums\PolicyStatus::Active)
            <div class="alert alert-info d-flex align-items-center small mb-0">
                <i class="fa-solid fa-calendar-xmark me-2"></i>
                <div>
                    La póliza vence en <strong>{{ $daysToExpire }} día{{ $daysToExpire === 1 ? '' : 's' }}</strong>.
                    Considera contactar al cliente para renovación.
                </div>
            </div>
            @endif

    </div>
</div>

{{-- Register payment modal (hidden for domiciliado) --}}
@if($nextPayment && !$policy->isDomiciliado())
<div class="modal fade" id="registerPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="paymentForm">
                @csrf
                <input type="hidden" name="payment_id" id="modalPaymentId" value="{{ $nextPayment->id }}">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fa-solid fa-money-bill-wave me-2 text-success"></i>
                        Registrar pago
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">

                    <div id="paymentFormError" class="alert alert-danger d-none small mb-3"></div>

                    <div class="mb-3">
                        <label class="form-label">Monto recibido</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number"
                                step="0.01"
                                class="form-control money"
                                name="amount_paid"
                                id="modalAmount"
                                value="{{ number_format($nextPayment->remainingAmount(), 2, '.', '') }}"
                                required>
                            <span class="input-group-text">{{ $policy->currency }}</span>
                        </div>
                        <div class="form-text">
                            Monto pendiente: ${{ number_format($nextPayment->remainingAmount(), 2) }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Método de pago</label>
                        <select class="form-select" name="payment_method" required>
                            @foreach(\App\Enums\PaymentMethod::cases() as $method)
                            <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fecha de pago</label>
                        <input type="date" class="form-control" name="paid_at" value="{{ now()->toDateString() }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Referencia <span class="text-muted">(opcional)</span></label>
                        <input type="text" class="form-control" name="reference" placeholder="No. de transferencia, últimos 4 de tarjeta, etc.">
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Notas <span class="text-muted">(opcional)</span></label>
                        <textarea class="form-control" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="paymentSubmitBtn" class="btn btn-success">
                        <i class="fa-solid fa-check me-1"></i> Registrar pago
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function() {
        const modal = document.getElementById('registerPaymentModal');
        const form = document.getElementById('paymentForm');
        const idEl = document.getElementById('modalPaymentId');
        const amtEl = document.getElementById('modalAmount');
        const btn = document.getElementById('paymentSubmitBtn');
        const err = document.getElementById('paymentFormError');

        // Populate modal when a row's mark-paid button opens it.
        modal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;
            const paymentId = trigger.dataset.paymentId;
            const amount = trigger.dataset.amount;
            if (paymentId) idEl.value = paymentId;
            if (amount) amtEl.value = parseFloat(amount).toFixed(2);
            err.classList.add('d-none');
        });

        // Submit via fetch to the API.
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            err.classList.add('d-none');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';

            const paymentId = idEl.value;
            const url = `{{ url('/api/polizas/' . $policy->id . '/pagos') }}/${paymentId}/confirmar`;

            try {
                const formData = new FormData(form);
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const data = await response.json();

                if (response.ok && data.success) {
                    // Reload to show updated payment row + progress bar.
                    window.location.reload();
                } else {
                    err.textContent = data.message || 'No se pudo registrar el pago.';
                    err.classList.remove('d-none');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Registrar pago';
                }
            } catch (e) {
                err.textContent = 'Error de red: ' + e.message;
                err.classList.remove('d-none');
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Registrar pago';
            }
        });
    })();
</script>
@endpush
@endif

@endsection
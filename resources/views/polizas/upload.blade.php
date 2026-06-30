{{-- resources/views/polizas/upload.blade.php --}}
@extends('layouts.app')

@section('title', 'Cargar póliza — Insurance Manager')

@section('content')

    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item">
                <a href="{{ route('polizas.index') }}" class="text-decoration-none">
                    <i class="fa-solid fa-arrow-left me-1"></i> Pólizas
                </a>
            </li>
            <li class="breadcrumb-item active">Cargar póliza</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1 fw-semibold">Cargar póliza</h1>
            <p class="text-muted mb-0">
                El agente AI extraerá los datos automáticamente. Revísalos antes de guardar.
            </p>
        </div>
    </div>

    <div class="row g-4">

        {{-- LEFT: dropzone --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4">

                    <form id="uploadForm" enctype="multipart/form-data">
                        @csrf

                        {{-- The dropzone --}}
                        <label id="dropzone" for="polizaInput" class="dropzone d-block text-center p-5 mb-3">
                            <div id="dropzoneIdle">
                                <i class="fa-solid fa-cloud-arrow-up fs-1 d-block mb-3 text-primary"></i>
                                <div class="h5 mb-1">Arrastra el archivo aquí</div>
                                <div class="text-muted mb-3">o haz clic para seleccionar</div>
                                <div class="small text-muted">
                                    <i class="fa-solid fa-file-pdf me-1"></i> PDF
                                    <span class="mx-2">·</span>
                                    <i class="fa-solid fa-file-word me-1"></i> DOC, DOCX
                                    <span class="mx-2">·</span>
                                    Máximo 10 MB
                                </div>
                            </div>

                            {{-- File selected, ready to upload --}}
                            <div id="dropzoneFile" class="d-none">
                                <i class="fa-solid fa-file-circle-check fs-1 d-block mb-3 text-success"></i>
                                <div class="h5 mb-1" id="fileName">archivo.pdf</div>
                                <div class="small text-muted mb-3" id="fileSize">— KB</div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearFile">
                                    <i class="fa-solid fa-xmark me-1"></i> Quitar
                                </button>
                            </div>

                            {{-- Processing state --}}
                            <div id="dropzoneProcessing" class="d-none">
                                <div class="spinner-border text-primary mb-3" role="status">
                                    <span class="visually-hidden">Procesando...</span>
                                </div>
                                <div class="h5 mb-1" id="processingStep">Extrayendo texto del documento...</div>
                                <div class="small text-muted">Esto puede tomar unos segundos</div>
                                <div class="progress mt-3 mx-auto" style="max-width: 300px; height: 4px;">
                                    <div id="processingBar" class="progress-bar progress-bar-striped progress-bar-animated"
                                         role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                        </label>

                        <input type="file"
                               id="polizaInput"
                               name="poliza"
                               accept=".pdf,.doc,.docx"
                               class="d-none">

                        {{-- Error display --}}
                        <div id="errorAlert" class="alert alert-danger d-none">
                            <div class="d-flex">
                                <i class="fa-solid fa-circle-exclamation fs-4 me-3"></i>
                                <div class="flex-grow-1">
                                    <strong>No se pudo procesar el archivo</strong>
                                    <div id="errorMessage" class="small mt-1"></div>
                                    <ul id="errorList" class="small mt-2 mb-0"></ul>
                                </div>
                            </div>
                        </div>

                        {{-- Success result preview --}}
                        <div id="successAlert" class="alert alert-success d-none">
                            <div class="d-flex">
                                <i class="fa-solid fa-circle-check fs-4 me-3"></i>
                                <div class="flex-grow-1">
                                    <strong>Póliza creada correctamente</strong>
                                    <div class="small mt-1" id="successDetails"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Submit button --}}
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="{{ route('polizas.index') }}" class="btn btn-outline-secondary">
                                Cancelar
                            </a>
                            <button type="submit" id="submitBtn" class="btn btn-primary" disabled>
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i>
                                Procesar con AI
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

        {{-- RIGHT: help sidebar --}}
        <div class="col-lg-4">

            <div class="card mb-4">
                <div class="card-header bg-white border-bottom">
                    <h2 class="h6 mb-0">
                        <i class="fa-solid fa-circle-info me-2 text-primary"></i>
                        ¿Cómo funciona?
                    </h2>
                </div>
                <div class="card-body">
                    <ol class="small ps-3 mb-0">
                        <li class="mb-2">
                            <strong>Sube el documento</strong> de la póliza en PDF o Word.
                        </li>
                        <li class="mb-2">
                            El agente AI <strong>extrae</strong> cliente, vehículos, montos y fechas.
                        </li>
                        <li class="mb-2">
                            Se <strong>crea la póliza</strong> y se genera el calendario de pagos.
                        </li>
                        <li class="mb-0">
                            Si algún dato necesita confirmación, la póliza queda
                            <span class="badge bg-warning">Pendiente de revisión</span>.
                        </li>
                    </ol>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-white border-bottom">
                    <h2 class="h6 mb-0">
                        <i class="fa-solid fa-lightbulb me-2 text-primary"></i>
                        Para mejores resultados
                    </h2>
                </div>
                <div class="card-body">
                    <ul class="small ps-3 mb-0">
                        <li class="mb-2">Usa el PDF original de la aseguradora cuando sea posible.</li>
                        <li class="mb-2">Los PDFs escaneados pueden no funcionar. Si falla, abre el documento en Google Docs y guárdalo como PDF.</li>
                        <li class="mb-0">El RFC del cliente puede estar incompleto en el documento — podrás completarlo después.</li>
                    </ul>
                </div>
            </div>

            <div class="alert alert-info d-flex align-items-start small mb-0">
                <i class="fa-solid fa-shield-halved me-2 mt-1"></i>
                <div>
                    El archivo se procesa de forma segura. Solo se guardan los datos extraídos en tu base de datos.
                </div>
            </div>
        </div>
    </div>

@endsection

@push('head')
<style>
    .dropzone {
        border: 2px dashed var(--color-border-strong, #d1cdc0);
        border-radius: var(--radius-md, 10px);
        background-color: var(--color-surface-alt, #f3f1ec);
        cursor: pointer;
        transition: border-color 0.2s ease, background-color 0.2s ease;
        min-height: 240px;
    }

    .dropzone:hover,
    .dropzone.dragover {
        border-color: var(--color-accent, #2563eb);
        background-color: var(--color-info-bg, #eff6ff);
    }

    .dropzone.has-file {
        border-style: solid;
        border-color: var(--color-success-border, #bbf7d0);
        background-color: var(--color-success-bg, #f0fdf4);
        cursor: default;
    }

    .dropzone.processing {
        border-color: var(--color-info-border, #bfdbfe);
        background-color: var(--color-info-bg, #eff6ff);
        cursor: wait;
    }

    .dropzone.processing:hover {
        border-color: var(--color-info-border, #bfdbfe);
        background-color: var(--color-info-bg, #eff6ff);
    }
</style>
@endpush

@push('scripts')
<script>
(function() {
    const form        = document.getElementById('uploadForm');
    const input       = document.getElementById('polizaInput');
    const dropzone    = document.getElementById('dropzone');
    const idleView    = document.getElementById('dropzoneIdle');
    const fileView    = document.getElementById('dropzoneFile');
    const procView    = document.getElementById('dropzoneProcessing');
    const fileName    = document.getElementById('fileName');
    const fileSize    = document.getElementById('fileSize');
    const clearBtn    = document.getElementById('clearFile');
    const submitBtn   = document.getElementById('submitBtn');
    const errorAlert  = document.getElementById('errorAlert');
    const errorMsg    = document.getElementById('errorMessage');
    const errorList   = document.getElementById('errorList');
    const successAlrt = document.getElementById('successAlert');
    const successDet  = document.getElementById('successDetails');
    const procStep    = document.getElementById('processingStep');
    const procBar     = document.getElementById('processingBar');

    const MAX_SIZE = 10 * 1024 * 1024; // 10 MB
    const ALLOWED  = ['application/pdf', 'application/msword',
                      'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

    // ── Drag and drop handlers ──────────────────────────────────────────
    ['dragenter', 'dragover'].forEach(evt => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (!dropzone.classList.contains('processing')) {
                dropzone.classList.add('dragover');
            }
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('dragover');
        });
    });

    dropzone.addEventListener('drop', (e) => {
        if (dropzone.classList.contains('processing')) return;
        const file = e.dataTransfer.files[0];
        if (file) handleFile(file);
    });

    input.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) handleFile(file);
    });

    clearBtn.addEventListener('click', (e) => {
        e.preventDefault();
        resetForm();
    });

    // ── File validation ─────────────────────────────────────────────────
    function handleFile(file) {
        clearAlerts();

        const ext = file.name.split('.').pop().toLowerCase();
        if (!['pdf', 'doc', 'docx'].includes(ext)) {
            showError('Tipo de archivo no soportado. Usa PDF, DOC o DOCX.');
            return;
        }

        if (file.size > MAX_SIZE) {
            showError('El archivo es demasiado grande. El límite es 10 MB.');
            return;
        }

        // Move the file into the input so the form submission picks it up.
        const dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;

        fileName.textContent = file.name;
        fileSize.textContent = formatBytes(file.size);

        idleView.classList.add('d-none');
        fileView.classList.remove('d-none');
        dropzone.classList.add('has-file');
        submitBtn.disabled = false;
    }

    function resetForm() {
        input.value = '';
        idleView.classList.remove('d-none');
        fileView.classList.add('d-none');
        procView.classList.add('d-none');
        dropzone.classList.remove('has-file', 'processing');
        submitBtn.disabled = true;
        clearAlerts();
    }

    // ── Form submission ─────────────────────────────────────────────────
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!input.files[0]) return;

        clearAlerts();
        startProcessing();

        try {
            const formData = new FormData();
            formData.append('poliza', input.files[0]);

            const response = await fetch('{{ url('/api/poliza/extract') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await response.json();

            if (response.ok && data.success) {
                showSuccess(data);
            } else {
                showApiError(data);
            }
        } catch (err) {
            showError('Error de red: ' + err.message);
            resetProcessingUI();
        }
    });

    // ── UI state transitions ────────────────────────────────────────────
    function startProcessing() {
        fileView.classList.add('d-none');
        procView.classList.remove('d-none');
        dropzone.classList.add('processing');
        dropzone.classList.remove('has-file');
        submitBtn.disabled = true;

        // Fake progress through narrative steps. Real progress would need
        // a WebSocket; for now, telegraph what's happening.
        const steps = [
            { at: 200,   pct: 15, msg: 'Extrayendo texto del documento...' },
            { at: 1500,  pct: 35, msg: 'Procesando con el agente AI...' },
            { at: 5000,  pct: 70, msg: 'Validando datos extraídos...' },
            { at: 8000,  pct: 90, msg: 'Guardando póliza y pagos...' },
        ];
        steps.forEach(s => setTimeout(() => {
            if (procView.classList.contains('d-none')) return;
            procStep.textContent = s.msg;
            procBar.style.width = s.pct + '%';
        }, s.at));
    }

    function resetProcessingUI() {
        procView.classList.add('d-none');
        fileView.classList.remove('d-none');
        dropzone.classList.remove('processing');
        dropzone.classList.add('has-file');
        submitBtn.disabled = false;
    }

    function showSuccess(data) {
        procBar.style.width = '100%';
        procStep.textContent = '✓ Listo';

        successAlrt.classList.remove('d-none');
        const meta = data.meta || {};
        const reviewBadge = data.needs_review
            ? '<span class="badge bg-warning ms-1">Necesita revisión</span>'
            : '';
        const renewalBadge = meta.is_renewal
            ? '<span class="badge bg-info ms-1"><i class="fa-solid fa-rotate me-1"></i>Renovación</span>'
            : '';
        const renewalNote = meta.is_renewal
            ? '<div class="mt-1"><i class="fa-solid fa-link me-1 text-info"></i>Vinculada como renovación. El periodo anterior se marcó como renovado.</div>'
            : '';
        successDet.innerHTML = `
            <div>Cliente: ${meta.client_was_created ? 'creado' : 'existente'}.
            ${meta.items_created} concepto(s), ${meta.payments_created} pago(s) generado(s).</div>
            ${renewalNote}
            ${renewalBadge}${reviewBadge}
        `;

        // Redirect to the detail page after a short pause.
        if (data.policy && data.policy.id) {
            setTimeout(() => {
                window.location.href = '{{ url('/polizas') }}/' + data.policy.id;
            }, meta.is_renewal ? 2500 : 1500);
        }
    }

    function showApiError(data) {
        resetProcessingUI();
        showError(data.message || 'Error desconocido al procesar el archivo.', data.errors || []);
    }

    function showError(message, errors = []) {
        errorMsg.textContent = message;
        errorList.innerHTML = '';
        errors.forEach(err => {
            const li = document.createElement('li');
            li.textContent = err;
            errorList.appendChild(li);
        });
        errorAlert.classList.remove('d-none');
    }

    function clearAlerts() {
        errorAlert.classList.add('d-none');
        successAlrt.classList.add('d-none');
    }

    // ── Helpers ─────────────────────────────────────────────────────────
    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1024 / 1024).toFixed(2) + ' MB';
    }
})();
</script>
@endpush

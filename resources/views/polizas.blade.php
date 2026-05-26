<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ligas Padel')</title>

    @vite(['resources/css/app.scss', 'resources/js/app.js'])

    @stack('head')
</head>

<body>
    <input id="api_url" type="hidden" value="{{route('api')}}">
    <main class="container">
        <form class="needs-validation" id="create_form" novalidate>
            <div class="card card-dark shadow-sm border border-dark text-dark mb-md-5">
                <div class="card-body p-4">
                    <div class="pb-4">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fa-solid fa-file-contract text-primary"></i>
                            <h5 class="mb-0 fw-semibold">Subir Escritura</h5>
                        </div>

                        <p class="text-muted small mb-0">
                            Arrastra y suelta tu archivo o haz clic para seleccionar
                        </p>
                    </div>

                    <div class="mb-2 upload-wrapper" data-type="escritura">

                        <!-- FILE INPUT -->
                        <input
                            type="file"
                            name="poliza"
                            class="documentInput d-none"
                            accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">

                        <!-- DROP ZONE -->
                        <div
                            class="dropZone border border-dark border-dashed rounded-3 text-center p-5 cursor-pointer">

                            <i class="fa-solid fa-cloud-arrow-up fa-2x text-muted mb-2"></i>

                            <p class="text-muted mb-1">
                                Arrastra el documento o haz clic para subir
                            </p>

                            <small class="text-muted">
                                DOC, DOCX, PDF hasta 5MB
                            </small>

                            <div class="fileName mt-3 fw-semibold text-primary d-none"></div>

                        </div>

                    </div>

                    <small class="text-muted">
                        Formatos soportados: PDF, Word (.doc, .docx)
                    </small>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary w-100">
                            Subir
                        </button>
                    </div>

                </div>
            </div>
        </form>
    </main>


    {{-- Toast container for window.notify() --}}
    <div id="toast-container" class="toast-container position-fixed bottom-0 end-0 p-3"></div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {

            const form = document.getElementById('create_form');

            const wrappers = document.querySelectorAll('.upload-wrapper');

            wrappers.forEach(wrapper => {

                const input = wrapper.querySelector('.documentInput');
                const dropZone = wrapper.querySelector('.dropZone');
                const fileName = wrapper.querySelector('.fileName');

                // OPEN FILE SELECTOR
                dropZone.addEventListener('click', () => {
                    input.click();
                });

                // FILE SELECT
                input.addEventListener('change', () => {
                    handleFile(input.files[0], fileName);
                });

                // DRAG EVENTS
                ['dragenter', 'dragover'].forEach(eventName => {
                    dropZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();

                        dropZone.classList.add('border-primary', 'bg-light');
                    });
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    dropZone.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();

                        dropZone.classList.remove('border-primary', 'bg-light');
                    });
                });

                // DROP FILE
                dropZone.addEventListener('drop', (e) => {

                    const files = e.dataTransfer.files;

                    if (files.length > 0) {

                        input.files = files;

                        handleFile(files[0], fileName);
                    }

                });

            });

            // SHOW FILE NAME
            function handleFile(file, fileNameElement) {

                if (!file) return;

                fileNameElement.textContent = file.name;
                fileNameElement.classList.remove('d-none');

            }

            // FORM SUBMIT
            form.addEventListener('submit', async (e) => {

                e.preventDefault();

                const submitBtn = form.querySelector('button[type="submit"]');

                const fileInput = form.querySelector('.documentInput');

                if (!fileInput.files.length) {
                    alert('Selecciona un archivo');
                    return;
                }

                const formData = new FormData();

                formData.append('poliza', fileInput.files[0]);

                try {

                    submitBtn.disabled = true;
                    submitBtn.innerHTML = `
                <span class="spinner-border spinner-border-sm me-2"></span>
                Subiendo...
            `;
                    let api_url = document.getElementById("api_url").value;
                    const response = await fetch(`${api_url}/poliza/extract`, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document
                                .querySelector('meta[name="csrf-token"]')
                                ?.getAttribute('content')
                        }
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        throw data;
                    }

                    console.log(data);

                    alert('Archivo procesado correctamente');

                } catch (error) {

                    console.error(error);

                    alert(
                        error.message ||
                        'Ocurrió un error al procesar el archivo'
                    );

                } finally {

                    submitBtn.disabled = false;

                    submitBtn.innerHTML = 'Subir';

                }

            });

        });
    </script>
</body>

</html>
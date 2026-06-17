{{-- resources/views/profile/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Mi perfil — Insurance Manager')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h1 class="h3 mb-1 fw-semibold">Mi perfil</h1>
        <p class="text-muted mb-0">Administra tu información de cuenta</p>
    </div>
</div>

{{-- Flash messages --}}
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
    <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('warning'))
<div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
    <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('warning') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Identity header --}}
<div class="card mb-4">
    <div class="card-body d-flex align-items-center gap-3">
        <span class="app-header__avatar" style="width:64px;height:64px;font-size:1.75rem;">
            {{ strtoupper(mb_substr($user->name ?? 'A', 0, 1)) }}
        </span>
        <div>
            <div class="h4 mb-1 fw-semibold">{{ $user->name }}</div>
            <div class="text-muted">
                <i class="fa-solid fa-envelope me-1"></i>{{ $user->email }}
                <span class="badge bg-light text-dark ms-2">
                    {{ $user->role->label() ?? 'Agente' }}
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">

    {{-- ─────────── Personal info ─────────── --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-id-card me-2 text-primary"></i>
                    Información personal
                </h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $user->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" value="{{ $user->email }}" disabled>
                        <div class="form-text">
                            El correo se administra desde tu cuenta de acceso y no se puede cambiar aquí.
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Teléfono <span class="text-muted">(opcional)</span></label>
                        <input type="text" name="phone"
                            class="form-control @error('phone') is-invalid @enderror"
                            value="{{ old('phone', $user->phone) }}" placeholder="229 123 4567">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-check me-1"></i> Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ─────────── Password ─────────── --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white border-bottom">
                <h2 class="h6 mb-0">
                    <i class="fa-solid fa-lock me-2 text-primary"></i>
                    Cambiar contraseña
                </h2>
            </div>
            <div class="card-body">

                <div id="pwAlert" class="alert d-none small mb-3"></div>

                <form id="passwordForm">
                    <div class="mb-3">
                        <label class="form-label">Contraseña actual</label>
                        <input type="password" id="currentPassword" class="form-control" required
                            autocomplete="current-password">
                        <div class="form-text">
                            Por seguridad, confirma tu contraseña actual antes de cambiarla.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nueva contraseña</label>
                        <input type="password" id="newPassword" class="form-control" required
                            minlength="6" autocomplete="new-password">
                        <div class="form-text">Mínimo 6 caracteres.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Confirmar nueva contraseña</label>
                        <input type="password" id="newPasswordConfirm" class="form-control" required
                            minlength="6" autocomplete="new-password">
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" id="pwSubmit" class="btn btn-primary">
                            <i class="fa-solid fa-key me-1"></i> Actualizar contraseña
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
{{-- Firebase SDK for client-side password change --}}
<script type="module">
    import {
        initializeApp
    } from 'https://www.gstatic.com/firebasejs/10.12.0/firebase-app.js';
    import {
        getAuth,
        EmailAuthProvider,
        reauthenticateWithCredential,
        updatePassword,
    } from 'https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js';

    // Firebase web config — expose these via your .env / config.
    // They are NOT secrets (they're public client config), but keep them
    // out of source by reading from a meta tag or a JS config endpoint.
    const firebaseConfig = {
        apiKey: "{{ config('services.firebase.api_key') }}",
        authDomain: "{{ config('services.firebase.auth_domain') }}",
        projectId: "{{ config('services.firebase.project_id') }}",
    };

    const app = initializeApp(firebaseConfig);
    const auth = getAuth(app);

    const form = document.getElementById('passwordForm');
    const alertEl = document.getElementById('pwAlert');
    const submit = document.getElementById('pwSubmit');

    function showAlert(type, message) {
        alertEl.className = 'alert alert-' + type + ' small mb-3';
        alertEl.textContent = message;
        alertEl.classList.remove('d-none');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertEl.classList.add('d-none');

        const current = document.getElementById('currentPassword').value;
        const next = document.getElementById('newPassword').value;
        const confirm = document.getElementById('newPasswordConfirm').value;

        if (next !== confirm) {
            showAlert('danger', 'Las contraseñas nuevas no coinciden.');
            return;
        }

        const user = auth.currentUser;
        if (!user) {
            showAlert('danger', 'Tu sesión de Firebase expiró. Recarga la página e inicia sesión de nuevo.');
            return;
        }

        submit.disabled = true;
        submit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';

        try {
            // Re-authenticate (Firebase requires this for sensitive ops).
            const credential = EmailAuthProvider.credential(user.email, current);
            await reauthenticateWithCredential(user, credential);

            // Then change the password.
            await updatePassword(user, next);

            form.reset();
            showAlert('success', 'Contraseña actualizada correctamente.');
        } catch (err) {
            let msg = 'No se pudo cambiar la contraseña.';
            if (err.code === 'auth/wrong-password' || err.code === 'auth/invalid-credential') {
                msg = 'La contraseña actual es incorrecta.';
            } else if (err.code === 'auth/weak-password') {
                msg = 'La nueva contraseña es demasiado débil (mínimo 6 caracteres).';
            } else if (err.code === 'auth/too-many-requests') {
                msg = 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.';
            }
            showAlert('danger', msg);
        } finally {
            submit.disabled = false;
            submit.innerHTML = '<i class="fa-solid fa-key me-1"></i> Actualizar contraseña';
        }
    });
</script>
@endpush
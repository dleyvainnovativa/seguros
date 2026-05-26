@extends('main')

@section('title', 'Crear Cuenta')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card mt-5">
            <div class="card-body p-4">
                <h2 class="text-center mb-4">
                    <i class="fa-solid fa-trophy text-primary"></i>
                    Ligas Padel
                </h2>
                <h5 class="text-center text-muted mb-4">Crear Cuenta</h5>

                <div id="registerAlert" class="alert d-none" role="alert"></div>

                <form id="registerForm">
                    <div class="mb-3">
                        <label for="name" class="form-label">
                            <i class="fa-solid fa-user me-1"></i>Nombre completo
                        </label>
                        <input type="text" class="form-control" id="name" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fa-solid fa-envelope me-1"></i>Email
                        </label>
                        <input type="email" class="form-control" id="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fa-solid fa-lock me-1"></i>Contraseña
                        </label>
                        <input type="password" class="form-control" id="password" minlength="6" required>
                        <small class="text-muted">Mínimo 6 caracteres</small>
                    </div>

                    <div class="mb-3">
                        <label for="password_confirm" class="form-label">
                            <i class="fa-solid fa-lock me-1"></i>Confirmar contraseña
                        </label>
                        <input type="password" class="form-control" id="password_confirm" minlength="6" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-icon justify-content-center" id="registerBtn">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>Crear cuenta</span>
                    </button>
                </form>

                <hr class="my-4">

                <p class="text-center mb-0">
                    ¿Ya tienes cuenta?
                    <a href="{{ route('login') }}" class="text-decoration-none">Inicia sesión</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
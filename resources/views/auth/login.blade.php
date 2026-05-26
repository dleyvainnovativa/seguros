@extends('action')

@section('title', 'Iniciar Sesión')
@vite(["resources/css/login.css"])

@section('content')


<div class="h-custom-screen p-0 h-100 bg-dark">
    <div class="row g-0 h-100">

        <!-- Panel izquierdo -->
        <div class="col-lg-6 text-bg-light marketing-panel d-none d-lg-flex flex-column justify-content-between p-5">
            <div class="d-flex align-items-center gap-3">
                <img src="{{asset('img/logo.png')}}?v={{ time() }}" width="120" alt="">

            </div>

            <div class="my-auto">
                <h1 class="display-5 fw-bold mb-3">
                    Gestiona tus pólizas y clientes con {{ env("APP_NAME") }}.
                </h1>

                <p class="fs-5">
                    Accede a la plataforma para administrar pólizas, registrar pagos,
                    consultar información de asegurados y mantener el control de tu operación
                    de seguros de forma rápida y segura.
                </p>
            </div>

            <div class="d-flex justify-content-between small text-muted">
                <span>© 2026 {{env("APP_NAME")}}. Todos los derechos reservados.</span>
                <a href="#" class="text-decoration-none">
                    Aviso de privacidad
                </a>
            </div>
        </div>

        <!-- Panel derecho -->
        <div class="col-lg-6 col-12 login-panel px-4 card-dark bg-white">
            <div class="container col-lg-8 col-xl-6 col-12">

                <div class="text-center d-lg-none mb-2">
                    <img src="{{asset('img/logo.png')}}?v={{ time() }}" width="70" alt="">

                </div>

                <div class="text-center mb-4 d-none d-lg-block">
                    <h2 class="fw-bold mb-2 text-dark">
                        Inicia sesión
                    </h2>
                    <p class="text-muted">
                        Accede a tu cuenta para continuar con tu compra.
                    </p>
                </div>

                <div class="text-center mb-4 d-lg-none">
                    <small class="text-muted">
                        Accede a tu cuenta para continuar con tu compra.
                    </small>
                </div>

                <div id="loginAlert" class="alert d-none" role="alert"></div>

                <form id="loginForm">
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fa-solid fa-envelope me-1"></i>Email
                        </label>
                        <input type="email" class="form-control" id="email" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fa-solid fa-lock me-1"></i>Contraseña
                        </label>
                        <input type="password" class="form-control" id="password" required>
                    </div>

                    <div class="text-end mb-3">
                        <a href="#" id="forgotPasswordLink" class="small text-decoration-none">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>

                    <button type="submit" class="btn btn-primary text-light w-100 btn-icon justify-content-center" id="loginBtn">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        <span>Ingresar</span>
                    </button>
                </form>

                <hr class="my-4">

                <p class="text-center mb-0">
                    ¿No tienes cuenta?
                    <a href="{{ route('register') }}" class="text-decoration-none">Regístrate</a>
                </p>
            </div>
        </div>

    </div>
</div>

<!-- <div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card mt-5">
            <div class="card-body p-4">
                <h2 class="text-center mb-4">
                    <i class="fa-solid fa-trophy text-primary"></i>
                    Ligas Padel
                </h2>
                <h5 class="text-center text-muted mb-4">Iniciar Sesión</h5>

                <div id="loginAlert" class="alert d-none" role="alert"></div>

                <form id="loginForm">
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fa-solid fa-envelope me-1"></i>Email
                        </label>
                        <input type="email" class="form-control" id="email" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fa-solid fa-lock me-1"></i>Contraseña
                        </label>
                        <input type="password" class="form-control" id="password" required>
                    </div>

                    <div class="text-end mb-3">
                        <a href="#" id="forgotPasswordLink" class="small text-decoration-none">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-icon justify-content-center" id="loginBtn">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        <span>Ingresar</span>
                    </button>
                </form>

                <hr class="my-4">

                <p class="text-center mb-0">
                    ¿No tienes cuenta?
                    <a href="{{ route('register') }}" class="text-decoration-none">Regístrate</a>
                </p>
            </div>
        </div>
    </div>
</div> -->
@endsection
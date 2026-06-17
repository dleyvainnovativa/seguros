{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Seguros App')</title>

    <link rel="icon" type="image/png" href="{{ asset('img/icon/favicon-96x96.png')}}?v={{ time() }}" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/icon/favicon.svg')}}?v={{ time() }}" />
    <link rel="shortcut icon" href="{{ asset('img/icon/favicon.ico')}}?v={{ time() }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/icon/apple-touch-icon.png')}}?v={{ time() }}" />
    <meta name="apple-mobile-web-app-title" content="{{ env('APP_NAME')}}" />
    <link rel="manifest" href="{{ asset('img/icon/site.webmanifest')}}?v={{ time() }}" />
    <meta name="apple-mobile-web-app-capable" content="yes">
    @vite(['resources/css/app.scss', 'resources/css/theme.css', 'resources/js/app.js'])

    @stack('head')
</head>

<body>

    {{-- ───────────────────────  HEADER  ─────────────────────── --}}
    <header class="app-header">
        <div class="container-fluid px-3 px-lg-4">
            <div class="d-flex align-items-center" style="height: 60px;">

                {{-- Mobile drawer toggle --}}
                <button class="btn btn-link text-decoration-none app-header__toggle d-lg-none p-0 me-2"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#mobileNav"
                    aria-controls="mobileNav"
                    aria-label="Abrir menú">
                    <i class="fa-solid fa-bars fs-5"></i>
                </button>

                {{-- Brand --}}
                <a class="app-header__brand text-decoration-none d-flex align-items-center" href="{{ url('/') }}">
                    <span class="app-header__brand-mark">
                        <i class="fa-solid fa-shield-halved"></i>
                    </span>
                    <span class="app-header__brand-text d-none d-sm-inline">
                        Seguros App
                    </span>
                </a>

                {{-- Primary nav — desktop --}}
                <nav class="app-header__nav d-none d-lg-flex ms-4" aria-label="Navegación principal">
                    <a href="{{ route('polizas.index') }}"
                        class="app-header__link {{ request()->routeIs('polizas.index') || request()->routeIs('polizas.show') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-file-contract"></i>
                        <span>Pólizas</span>
                    </a>
                    <a href="{{ route('clientes.index') }}" class="app-header__link {{ request()->routeIs('clientes.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-users"></i>
                        <span>Clientes</span>
                    </a>
                    <a href="{{ route('reportes.index') }}"
                        class="app-header__link {{ request()->routeIs('reportes.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-chart-line"></i>
                        <span>Reportes</span>
                    </a>
                </nav>

                {{-- Right cluster --}}
                <div class="ms-auto d-flex align-items-center gap-2">

                    {{-- Quick action: upload --}}
                    <a href="{{ route('polizas.create') }}"
                        class="btn btn-primary app-header__cta d-none d-md-inline-flex align-items-center">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i>
                        <span>Cargar póliza</span>
                    </a>

                    {{-- Search button (opens modal) --}}
                    <button class="btn btn-icon app-header__icon-btn"
                        type="button"
                        data-bs-toggle="modal"
                        data-bs-target="#searchModal"
                        title="Buscar (Ctrl + K)"
                        aria-label="Buscar">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>

                    {{-- User menu --}}
                    <div class="dropdown">
                        <button class="btn app-header__user-btn d-flex align-items-center"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <span class="app-header__avatar">
                                {{ strtoupper(mb_substr(auth()->user()?->name ?? 'A', 0, 1)) }}
                            </span>
                            <span class="d-none d-md-inline ms-2 text-start">
                                <span class="d-block small fw-semibold text-truncate" style="max-width: 140px;">
                                    {{ auth()->user()?->name ?? 'Agente' }}
                                </span>
                                <span class="d-block small text-muted text-truncate" style="max-width: 140px; line-height:1;">
                                    {{ auth()->user()?->email ?? '' }}
                                </span>
                            </span>
                            <i class="fa-solid fa-chevron-down d-none d-md-inline ms-2 small text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="dropdown-item-text d-md-none small">
                                <div class="fw-semibold">{{ auth()->user()?->name }}</div>
                                <div class="text-muted">{{ auth()->user()?->email }}</div>
                            </li>
                            <li class="d-md-none">
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    <i class="fa-solid fa-user me-2 text-muted"></i>Mi perfil
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Cerrar sesión
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- ───────────────────────  MOBILE DRAWER  ─────────────────────── --}}
    <div class="offcanvas offcanvas-start app-drawer" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel">
        <div class="offcanvas-header border-bottom">
            <a href="{{ url('/') }}" class="app-header__brand text-decoration-none d-flex align-items-center">
                <span class="app-header__brand-mark">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>
                <span class="app-header__brand-text">Seguros App</span>
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <nav class="app-drawer__nav flex-grow-1" aria-label="Navegación principal móvil">
                <a href="{{ route('polizas.index') }}"
                    class="app-drawer__link {{ request()->routeIs('polizas.*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-file-contract"></i>
                    <span>Pólizas</span>
                </a>
                <a href="{{ route('clientes.index') }}" class="app-drawer__link {{ request()->routeIs('clientes.*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-users"></i>
                    <span>Clientes</span>
                </a>
                <a href="{{ route('reportes.index') }}"
                    class="app-drawer__link {{ request()->routeIs('reportes.*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Reportes</span>
                </a>
                <hr class="my-2">
                <a href="{{ route('profile.edit') }}"
                    class="app-drawer__link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-user"></i>
                    <span>Mi perfil</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="app-drawer__link text-danger w-100 border-0 bg-transparent text-start">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </nav>

            {{-- Bottom action — thumb-reachable on mobile --}}
            <div class="p-3 border-top">
                <a href="{{ route('polizas.create') }}" class="btn btn-primary w-100">
                    <i class="fa-solid fa-cloud-arrow-up me-2"></i> Cargar póliza
                </a>
            </div>
        </div>
    </div>

    {{-- ───────────────────────  SEARCH MODAL  ─────────────────────── --}}
    <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body p-2">
                    <form action="{{ route('polizas.index') }}" method="GET">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="fa-solid fa-magnifying-glass text-muted"></i>
                            </span>
                            <input type="text"
                                name="search"
                                id="globalSearchInput"
                                class="form-control border-start-0"
                                placeholder="Buscar por cliente, RFC o póliza…"
                                autocomplete="off">
                        </div>
                        <div class="small text-muted px-2 pt-2 pb-1 d-flex justify-content-between">
                            <span>Presiona <kbd>Enter</kbd> para buscar</span>
                            <span><kbd>Esc</kbd> para cerrar</span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ───────────────────────  MAIN  ─────────────────────── --}}
    <main class="app-main container-fluid px-3 px-lg-4 py-4">
        @yield('content')
    </main>


    {{-- Ctrl/Cmd + K opens the search modal --}}
    <script>
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const modalEl = document.getElementById('searchModal');
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            }
        });

        // Auto-focus the search input when modal opens.
        document.getElementById('searchModal')?.addEventListener('shown.bs.modal', () => {
            document.getElementById('globalSearchInput')?.focus();
        });
    </script>

    @stack('scripts')
</body>

</html>
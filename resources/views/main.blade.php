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
    @include('partials.header')

    <main class="container">
        @yield('content')
    </main>

    @include('partials.footer')

    {{-- Toast container for window.notify() --}}
    <div id="toast-container" class="toast-container position-fixed bottom-0 end-0 p-3"></div>

    @stack('scripts')
</body>

</html>
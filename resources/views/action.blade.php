<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ligas Padel')</title>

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

<body class="bg-dark">
    @yield('content')


    {{-- Toast container for window.notify() --}}
    <div id="toast-container" class="toast-container position-fixed bottom-0 end-0 p-3"></div>

    @stack('scripts')
</body>

</html>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Digital Invitation'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 bg-warm">
    <header class="py-3 border-bottom bg-white">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="text-decoration-none font-serif fw-bold fs-5 text-primary d-flex align-items-center gap-2" href="{{ route('home') }}">
                <i class="bi bi-envelope-heart text-gold"></i>
                <span>{{ config('app.name', 'Digital Invitation') }}</span>
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Beranda
            </a>
        </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-center py-4">
        @yield('content')
    </main>

    <footer class="py-3 text-center small text-muted border-top bg-white">
        &copy; {{ date('Y') }} {{ config('app.name', 'Digital Invitation') }}
    </footer>

    @stack('scripts')
</body>
</html>

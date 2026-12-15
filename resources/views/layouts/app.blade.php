<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Digital Invitation'))</title>
    <meta name="description" content="@yield('meta_description', 'Platform SaaS pembuatan, pengelolaan, dan publikasi undangan digital pernikahan yang elegan dan modern.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-forest sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand font-serif fw-semibold d-flex align-items-center gap-2" href="{{ route('home') }}">
                <i class="bi bi-envelope-heart text-gold"></i>
                <span>{{ config('app.name', 'Digital Invitation') }}</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#manfaat">Manfaat</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#cara-kerja">Cara Kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#template">Template</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#paket">Paket</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#faq">FAQ</a></li>
                </ul>
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-gold btn-sm px-3" href="{{ route('register') }}">Daftar Gratis</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('customer.dashboard') }}">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('profile.edit') }}">Profil</a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
                            </form>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer id="kontak" class="bg-forest text-light pt-5 pb-4 mt-auto">
        <div class="container">
            <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-2 font-serif fs-5 fw-bold mb-2">
                        <i class="bi bi-envelope-heart text-gold"></i>
                        <span>{{ config('app.name', 'Digital Invitation') }}</span>
                    </div>
                    <p class="small text-white-50 mb-0">
                        Platform SaaS pembuatan, pengelolaan, dan publikasi undangan pernikahan digital dengan desain elegan dan pengelolaan tamu terpadu.
                    </p>
                </div>
                <div class="col-6 col-lg-3">
                    <h3 class="h6 text-gold fw-semibold mb-3">Navigasi</h3>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li><a href="{{ route('home') }}#template" class="text-white-50 text-decoration-none">Galeri Template</a></li>
                        <li><a href="{{ route('home') }}#paket" class="text-white-50 text-decoration-none">Paket Harga</a></li>
                        <li><a href="{{ route('home') }}#faq" class="text-white-50 text-decoration-none">FAQ</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <h3 class="h6 text-gold fw-semibold mb-3">Akun &amp; Bantuan</h3>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li><a href="{{ route('register') }}" class="text-white-50 text-decoration-none">Buat Akun Customer</a></li>
                        <li><a href="{{ route('login') }}" class="text-white-50 text-decoration-none">Masuk Dashboard</a></li>
                    </ul>
                </div>
            </div>
            <div class="pt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-white-50">
                <span>&copy; {{ date('Y') }} {{ config('app.name', 'Digital Invitation') }}. All rights reserved.</span>
                <span class="text-gold">Hybrid Elegant + Modern</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

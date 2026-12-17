<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Panel — ' . config('app.name', 'Digital Invitation'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="di-shell" x-data="{ sidebarCollapsed: false, mobileOpen: false }">
    {{-- Sidebar --}}
    <aside class="di-sidebar p-3 d-none d-lg-flex flex-column" :class="{ 'is-collapsed': sidebarCollapsed }">
        <div class="d-flex align-items-center justify-content-between mb-4 px-1">
            <a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-white d-flex align-items-center gap-2">
                <i class="bi bi-envelope-heart text-gold fs-4"></i>
                <span class="font-serif fw-bold di-brand-text">Admin Panel</span>
            </a>
            <button type="button" class="btn btn-sm btn-outline-light border-0" @click="sidebarCollapsed = !sidebarCollapsed" aria-label="Toggle Sidebar">
                <i class="bi bi-layout-sidebar"></i>
            </button>
        </div>

        <nav class="nav flex-column gap-1 flex-grow-1">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span class="di-nav-label">Dashboard</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                <i class="bi bi-people"></i>
                <span class="di-nav-label">Pengguna</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.template-categories.*') ? 'active' : '' }}" href="{{ route('admin.template-categories.index') }}">
                <i class="bi bi-tags"></i>
                <span class="di-nav-label">Kategori Template</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.templates.*') ? 'active' : '' }}" href="{{ route('admin.templates.index') }}">
                <i class="bi bi-palette2"></i>
                <span class="di-nav-label">Template Undangan</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}">
                <i class="bi bi-box-seam"></i>
                <span class="di-nav-label">Paket Berlangganan</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                <i class="bi bi-receipt"></i>
                <span class="di-nav-label">Pesanan</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">
                <i class="bi bi-credit-card"></i>
                <span class="di-nav-label">Pembayaran</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" href="{{ route('admin.subscriptions.index') }}">
                <i class="bi bi-card-checklist"></i>
                <span class="di-nav-label">Langganan</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}" href="{{ route('admin.analytics.index') }}">
                <i class="bi bi-bar-chart-line"></i>
                <span class="di-nav-label">Laporan &amp; Analytics</span>
            </a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                <i class="bi bi-person-gear"></i>
                <span class="di-nav-label">Profil Saya</span>
            </a>
            @yield('sidebar-menu')
        </nav>

        <div class="pt-3 border-top border-secondary border-opacity-25">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent text-white-50">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="di-nav-label">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Offcanvas Sidebar --}}
    <div class="offcanvas offcanvas-start bg-forest text-white" tabindex="-1" id="adminMobileSidebar">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title font-serif text-gold">Admin Panel</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <nav class="nav flex-column gap-1 flex-grow-1">
                <a class="nav-link text-white {{ request()->routeIs('admin.dashboard') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.dashboard') }}">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.users.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.users.index') }}">
                    <i class="bi bi-people me-2"></i> Pengguna
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.template-categories.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.template-categories.index') }}">
                    <i class="bi bi-tags me-2"></i> Kategori Template
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.templates.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.templates.index') }}">
                    <i class="bi bi-palette2 me-2"></i> Template Undangan
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.packages.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.packages.index') }}">
                    <i class="bi bi-box-seam me-2"></i> Paket Berlangganan
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.orders.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.orders.index') }}">
                    <i class="bi bi-receipt me-2"></i> Pesanan
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.payments.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.payments.index') }}">
                    <i class="bi bi-credit-card me-2"></i> Pembayaran
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.subscriptions.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.subscriptions.index') }}">
                    <i class="bi bi-card-checklist me-2"></i> Langganan
                </a>
                <a class="nav-link text-white {{ request()->routeIs('admin.analytics.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('admin.analytics.index') }}">
                    <i class="bi bi-bar-chart-line me-2"></i> Laporan &amp; Analytics
                </a>
                <a class="nav-link text-white {{ request()->routeIs('profile.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('profile.edit') }}">
                    <i class="bi bi-person-gear me-2"></i> Profil Saya
                </a>
                @yield('sidebar-menu-mobile')
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </button>
            </form>
        </div>
    </div>

    {{-- Main Content --}}
    <div class="di-main">
        <header class="di-topbar px-3 px-md-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-primary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileSidebar" aria-label="Buka Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 font-serif fw-bold mb-0">@yield('page-title', 'Dashboard')</h1>
            </div>
            <div class="d-flex align-items-center gap-3 small">
                <span class="text-muted d-none d-sm-inline">{{ auth()->user()->name }}</span>
                <x-status-badge :status="auth()->user()->role" />
            </div>
        </header>

        <main class="p-3 p-md-4 flex-grow-1">
            <x-alert />
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>

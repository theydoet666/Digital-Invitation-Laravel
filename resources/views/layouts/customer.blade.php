<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard — ' . config('app.name', 'Digital Invitation'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="di-shell" x-data="{ sidebarCollapsed: false }">
    {{-- Sidebar --}}
    <aside class="di-sidebar p-3 d-none d-lg-flex flex-column" :class="{ 'is-collapsed': sidebarCollapsed }">
        <div class="d-flex align-items-center justify-content-between mb-4 px-1">
            <a href="{{ route('customer.dashboard') }}" class="text-decoration-none text-white d-flex align-items-center gap-2">
                <i class="bi bi-envelope-heart text-gold fs-4"></i>
                <span class="font-serif fw-bold di-brand-text">Dashboard</span>
            </a>
            <button type="button" class="btn btn-sm btn-outline-light border-0" @click="sidebarCollapsed = !sidebarCollapsed" aria-label="Toggle Sidebar">
                <i class="bi bi-layout-sidebar"></i>
            </button>
        </div>

        <nav class="nav flex-column gap-1 flex-grow-1">
            <a class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}" href="{{ route('customer.dashboard') }}">
                <i class="bi bi-house-heart"></i>
                <span class="di-nav-label">Dashboard</span>
            </a>
            <a class="nav-link {{ request()->routeIs('customer.analytics.*', 'customer.invitations.analytics') ? 'active' : '' }}" href="{{ route('customer.analytics.index') }}">
                <i class="bi bi-bar-chart-line"></i>
                <span class="di-nav-label">Analytics</span>
            </a>
            <a class="nav-link {{ request()->routeIs('customer.invitations.index') || request()->routeIs('customer.invitations.show') || request()->routeIs('customer.invitations.edit') ? 'active' : '' }}" href="{{ route('customer.invitations.index') }}">
                <i class="bi bi-envelope-heart"></i>
                <span class="di-nav-label">Undangan Saya</span>
            </a>
            <a class="nav-link {{ request()->routeIs('customer.invitations.create') ? 'active' : '' }}" href="{{ route('customer.invitations.create') }}">
                <i class="bi bi-plus-circle"></i>
                <span class="di-nav-label">Buat Undangan Baru</span>
            </a>
            <a class="nav-link {{ request()->routeIs('customer.templates.*') ? 'active' : '' }}" href="{{ route('customer.templates.index') }}">
                <i class="bi bi-palette2"></i>
                <span class="di-nav-label">Pilih Template</span>
            </a>
            <a class="nav-link {{ request()->routeIs('customer.orders.*') ? 'active' : '' }}" href="{{ route('customer.orders.index') }}">
                <i class="bi bi-receipt"></i>
                <span class="di-nav-label">Pesanan &amp; Pembayaran</span>
            </a>
            <a class="nav-link {{ request()->routeIs('customer.subscriptions.*') ? 'active' : '' }}" href="{{ route('customer.subscriptions.index') }}">
                <i class="bi bi-card-checklist"></i>
                <span class="di-nav-label">Langganan &amp; Riwayat</span>
            </a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                <i class="bi bi-person-circle"></i>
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
    <div class="offcanvas offcanvas-start bg-forest text-white" tabindex="-1" id="customerMobileSidebar">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title font-serif text-gold">{{ config('app.name') }}</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <nav class="nav flex-column gap-1 flex-grow-1">
                <a class="nav-link text-white {{ request()->routeIs('customer.dashboard') ? 'fw-bold text-gold' : '' }}" href="{{ route('customer.dashboard') }}">
                    <i class="bi bi-house-heart me-2"></i> Dashboard
                </a>
                <a class="nav-link text-white {{ request()->routeIs('customer.analytics.*', 'customer.invitations.analytics') ? 'fw-bold text-gold' : '' }}" href="{{ route('customer.analytics.index') }}">
                    <i class="bi bi-bar-chart-line me-2"></i> Analytics
                </a>
                <a class="nav-link text-white {{ request()->routeIs('customer.invitations.index') ? 'fw-bold text-gold' : '' }}" href="{{ route('customer.invitations.index') }}">
                    <i class="bi bi-envelope-heart me-2"></i> Undangan Saya
                </a>
                <a class="nav-link text-white {{ request()->routeIs('customer.invitations.create') ? 'fw-bold text-gold' : '' }}" href="{{ route('customer.invitations.create') }}">
                    <i class="bi bi-plus-circle me-2"></i> Buat Undangan Baru
                </a>
                <a class="nav-link text-white {{ request()->routeIs('customer.templates.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('customer.templates.index') }}">
                    <i class="bi bi-palette2 me-2"></i> Pilih Template
                </a>
                <a class="nav-link text-white {{ request()->routeIs('customer.orders.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('customer.orders.index') }}">
                    <i class="bi bi-receipt me-2"></i> Pesanan &amp; Pembayaran
                </a>
                <a class="nav-link text-white {{ request()->routeIs('customer.subscriptions.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('customer.subscriptions.index') }}">
                    <i class="bi bi-card-checklist me-2"></i> Langganan &amp; Riwayat
                </a>
                <a class="nav-link text-white {{ request()->routeIs('profile.*') ? 'fw-bold text-gold' : '' }}" href="{{ route('profile.edit') }}">
                    <i class="bi bi-person-circle me-2"></i> Profil Saya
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
                <button class="btn btn-outline-primary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#customerMobileSidebar" aria-label="Buka Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 font-serif fw-bold mb-0">@yield('page-title', 'Dashboard')</h1>
            </div>
            <div class="d-flex align-items-center gap-2 small">
                <span class="text-muted">{{ auth()->user()->name }}</span>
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

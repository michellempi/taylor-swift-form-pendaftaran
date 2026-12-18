<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Portal · Concert Night')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/concert.css') }}?v={{ filemtime(public_path('css/concert.css')) }}" rel="stylesheet">
    @stack('head')
</head>
<body class="admin-body">
    <header class="admin-topbar">
        <div class="admin-topbar-inner">
            <a class="admin-brand" href="{{ session()->has('supabase_access_token') ? route('admin.registrations.index') : route('auth.login') }}">
                <span class="admin-brand-icon">✳</span>
                <div>
                    <span class="admin-brand-title">CONCERT NIGHT <span class="admin-badge-pill">ADMIN PORTAL</span></span>
                    <small>Supabase BaaS · Auth, CRUD &amp; Realtime DB</small>
                </div>
            </a>

            <nav class="admin-nav" aria-label="Admin navigation">
                @if (session()->has('supabase_access_token'))
                    <a href="{{ route('admin.registrations.index') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.registrations.index') ? 'is-active' : '' }}">
                        Dashboard Tiket
                    </a>
                    <a href="{{ route('admin.registrations.create') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.registrations.create') ? 'is-active' : '' }}">
                        + Tambah Data
                    </a>
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="admin-nav-link admin-nav-external">
                        Web Pengunjung ↗
                    </a>
                    <span class="admin-divider"></span>
                    <span class="admin-user-chip" title="{{ session('supabase_user.email') }}">
                        ● {{ session('supabase_user.full_name') ?: session('supabase_user.email') }}
                    </span>
                    <form method="POST" action="{{ route('auth.logout') }}" class="d-inline m-0">
                        @csrf
                        <button type="submit" class="admin-logout-btn">Logout</button>
                    </form>
                @else
                    <a href="{{ route('home') }}" class="admin-nav-link">← Ke Web Pengunjung</a>
                    <a href="{{ route('auth.login') }}"
                       class="admin-nav-link {{ request()->routeIs('auth.login') ? 'is-active' : '' }}">
                        Login Admin
                    </a>
                    <a href="{{ route('auth.register') }}"
                       class="admin-nav-link {{ request()->routeIs('auth.register') ? 'is-active' : '' }}">
                        Sign Up Admin
                    </a>
                @endif
            </nav>
        </div>
    </header>

    <div class="admin-shell">
        @if (session('status'))
            <div class="alert alert-success status-banner mb-4" role="status">
                <span>✦</span> {{ session('status') }}
            </div>
        @endif
        @yield('content')
    </div>

    <footer class="admin-footer">
        <div class="admin-footer-inner">
            <span><strong>Concert Night Admin Backoffice</strong> · Powered by Supabase Auth &amp; Realtime PostgreSQL</span>
            <a href="{{ route('home') }}">Buka Halaman Pengunjung (User Page) →</a>
        </div>
    </footer>

    <script src="{{ asset('js/concert.js') }}?v={{ filemtime(public_path('js/concert.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>

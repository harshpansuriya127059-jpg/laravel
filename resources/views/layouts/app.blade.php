<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Floor Tables') · Restaurant Table Management</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('tables.index') }}" class="brand" aria-label="Restaurant Table Management Home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 10h16"/>
                        <path d="M6 10v9"/>
                        <path d="M18 10v9"/>
                        <path d="M12 10v9"/>
                        <path d="M3 10a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2"/>
                        <path d="M7 5h10"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-title">TableOps</span>
                    <span class="brand-subtitle">Restaurant Table Management</span>
                </span>
            </a>

            <nav class="main-nav" aria-label="Primary navigation">
                <a href="{{ route('tables.index') }}" class="nav-link {{ request()->routeIs('tables.index') ? 'is-active' : '' }}">
                    All Tables
                </a>
                <a href="{{ route('reservations.create') }}" class="nav-link {{ request()->routeIs('reservations.*', 'tables.reserve') ? 'is-active' : '' }}">
                    Reserve &amp; Bill
                </a>
                <a href="{{ route('bills.index') }}" class="nav-link {{ request()->routeIs('bills.*') ? 'is-active' : '' }}">
                    Bills
                </a>
                <a href="{{ route('tables.create') }}" class="btn btn-primary btn-sm {{ request()->routeIs('tables.create') ? 'is-active' : '' }}">
                    <span aria-hidden="true">+</span> Add Table
                </a>
            </nav>
        </div>
    </header>

    <main class="site-main">
        <div class="container">
            @if (session('flash'))
                @php($flash = session('flash'))
                <div class="alert alert-{{ $flash['type'] ?? 'info' }}" role="{{ ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' }}" data-flash>
                    <div class="alert-content">
                        <span>{{ $flash['message'] ?? '' }}</span>
                    </div>
                    <button type="button" class="alert-close" aria-label="Dismiss notification" data-dismiss-flash>&times;</button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <span>Restaurant Table Management System · JSON File Storage</span>
            <span class="footer-links">
                <a href="{{ route('tables.index') }}">Floor Overview</a>
                <span aria-hidden="true">·</span>
                <a href="{{ route('tables.create') }}">Add New Table</a>
            </span>
        </div>
    </footer>
</body>
</html>

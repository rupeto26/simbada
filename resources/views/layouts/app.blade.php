<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f6f9" id="theme-color-meta">
    <script>
        (() => {
            try {
                const theme = localStorage.getItem('simba-theme') === 'dark' ? 'dark' : 'light';
                document.documentElement.dataset.theme = theme;
                document.documentElement.style.backgroundColor = theme === 'dark' ? '#18212b' : '#f3f6f9';
                document.documentElement.style.colorScheme = theme;
                document.getElementById('theme-color-meta')?.setAttribute('content', theme === 'dark' ? '#18212b' : '#f3f6f9');
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>
    @yield('meta')
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/simba-logo.png" type="image/png">
    <title>{{ $title ?? 'SIMBADA-SKP' }}</title>
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body @class([
    'receipt-page' => request()->routeIs('movements.receipt', 'stock-opnames.receipt'),
    'login-page' => request()->routeIs('login'),
])>
    <header>
        <div class="topbar">
            <a class="brand" href="{{ route('home') }}" aria-label="Ke beranda SIMBADA-SKP">
                <div class="brand-mark">
                    <img src="/icons/simba-logo.png" alt="Logo SIMBADA-SKP">
                </div>
                <div>
                    <h1>SIMBADA-SKP</h1>
                    <small>Sistem Informasi Manajemen Barang Persediaan</small>
                </div>
            </a>
            @auth
                @php
                    $notificationService = app(\App\Services\NotificationService::class);
                    $notificationItems = $notificationService->withReadState(auth()->user(), $notificationService->items(auth()->user()));
                    $notificationCounts = $notificationService->counts(auth()->user());
                    $unreadNotificationItems = $notificationItems->where('is_read', false)->values();
                    $notificationCount = $unreadNotificationItems->count();
                    $latestNotificationItems = $unreadNotificationItems->take(6);
                    $loginSummaryItems = collect($notificationService->summary(auth()->user(), $unreadNotificationItems))
                        ->where('count', '>', 0)
                        ->values()
                        ->all();
                    $pendingUserCount = $notificationCounts['user'];
                    $pendingMovementCount = $notificationCounts['movement'];
                    $pendingItemRequestCount = $notificationCounts['request'];
                    $lowStockCount = $notificationCounts['stock'];
                    $unverifiedMovementCount = $notificationCounts['verification-movement'];
                    $unverifiedOpnameCount = $notificationCounts['verification-opname'];
                @endphp
                <input id="menu-toggle" class="menu-toggle" type="checkbox">
                <label for="menu-toggle" class="menu-button">Menu</label>
                <nav class="main-menu">
                    <a class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><svg class="icon" viewBox="0 0 24 24" fill="none"><path d="M4 13h6V4H4v9Zm10 7h6V4h-6v16ZM4 20h6v-4H4v4Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>Dashboard</a>
                    @if (auth()->user()?->canReceiveStock() || auth()->user()?->canUseStock())
                        <a class="button" href="{{ route('movements.create') }}"><svg class="icon" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>Catat Transaksi</a>
                    @endif
                    <details class="nav-dropdown">
                        <summary class="menu-link {{ request()->routeIs('catalog.*') || request()->routeIs('stock.*') || request()->routeIs('movements.index') || request()->routeIs('stock-opnames.*') || request()->routeIs('reports.*') ? 'active' : '' }}">Operasional</summary>
                        <div class="nav-panel">
                            <a class="menu-link {{ request()->routeIs('catalog.*') ? 'active' : '' }}" href="{{ route('catalog.index') }}">Katalog Barang</a>
                            <a class="menu-link {{ request()->routeIs('stock.*') ? 'active' : '' }}" href="{{ route('stock.index') }}">Stok Barang</a>
                            <a class="menu-link {{ request()->routeIs('movements.index') ? 'active' : '' }}" href="{{ route('movements.index') }}">Histori Transaksi @if ($pendingMovementCount)<span class="nav-badge">{{ $pendingMovementCount }}</span>@endif</a>
                            <a class="menu-link {{ request()->routeIs('item-requests.*') ? 'active' : '' }}" href="{{ route('item-requests.index') }}">Request Barang @if ($pendingItemRequestCount)<span class="nav-badge">{{ $pendingItemRequestCount }}</span>@endif</a>
                            @if (auth()->user()?->isAdmin() || auth()->user()?->isPengelola())
                                <a class="menu-link {{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}" href="{{ route('stock-opnames.index') }}">Stock Opname</a>
                                <a class="menu-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">Laporan</a>
                            @endif
                            @if (auth()->user()?->canVerifyStockActivity())
                                <a class="menu-link {{ request()->routeIs('verify.*') ? 'active' : '' }}" href="{{ route('verify.scan') }}">Scan QR @if (($unverifiedMovementCount + $unverifiedOpnameCount) > 0)<span class="nav-badge">{{ $unverifiedMovementCount + $unverifiedOpnameCount }}</span>@endif</a>
                            @endif
                        </div>
                    </details>
                    @if (auth()->user()?->canManageItems())
                        <details class="nav-dropdown">
                            <summary class="menu-link {{ request()->routeIs('items.*') || request()->routeIs('categories.*') || request()->routeIs('locations.*') || request()->routeIs('units.*') || request()->routeIs('users.*') || request()->routeIs('audit-logs.*') ? 'active' : '' }}">Master Data @if ($pendingUserCount)<span class="nav-badge">{{ $pendingUserCount }}</span>@endif</summary>
                            <div class="nav-panel">
                                <a class="menu-link {{ request()->routeIs('items.*') ? 'active' : '' }}" href="{{ route('items.index') }}">Master Barang</a>
                                <a class="menu-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}">Kategori</a>
                                <a class="menu-link {{ request()->routeIs('locations.*') ? 'active' : '' }}" href="{{ route('locations.index') }}">Lokasi</a>
                                <a class="menu-link {{ request()->routeIs('units.*') ? 'active' : '' }}" href="{{ route('units.index') }}">Satuan</a>
                                <a class="menu-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">User @if ($pendingUserCount)<span class="nav-badge">{{ $pendingUserCount }}</span>@endif</a>
                                <a class="menu-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" href="{{ route('audit-logs.index') }}">Audit Log</a>
                            </div>
                        </details>
                    @endif
                </nav>
                <div class="profile-menu">
                    <details class="notification-dropdown">
                        <summary class="notification-bell {{ request()->routeIs('notifications.*') ? 'active' : '' }}" aria-label="Notifikasi{{ $notificationCount ? ': '.$notificationCount : '' }}" title="Notifikasi">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            @if ($notificationCount)
                                <span>{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span>
                            @endif
                        </summary>
                        <div class="notification-panel">
                            <div class="notification-panel-head"><strong>Notifikasi</strong><span>{{ $notificationCount }}</span></div>
                            <div class="notification-panel-list">
                                @forelse ($latestNotificationItems as $notification)
                                    <form action="{{ route('notifications.open', $notification['key']) }}" method="post">
                                        @csrf
                                        <button type="submit">
                                            <strong>{{ $notification['title'] }}</strong>
                                            <span>{{ $notification['message'] }}</span>
                                            <time>{{ $notification['occurred_at']?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</time>
                                        </button>
                                    </form>
                                @empty
                                    <p class="muted">Tidak ada notifikasi aktif.</p>
                                @endforelse
                            </div>
                            <a class="button" href="{{ route('notifications.index') }}">Lihat Semua Notifikasi</a>
                        </div>
                    </details>
                    <details class="profile-dropdown">
                        <summary class="profile-card">
                            @include('components.role-avatar', ['role' => auth()->user()->role])
                        </summary>
                        <div class="profile-panel">
                            <div class="profile-panel-head">
                                @include('components.role-avatar', ['role' => auth()->user()->role, 'large' => true])
                                <div class="profile-panel-identity">
                                    <strong>{{ auth()->user()->name }}</strong>
                                    <span>{{ auth()->user()->email }}</span>
                                    <span class="badge role">{{ auth()->user()->role }}</span>
                                </div>
                            </div>
                            <div class="profile-panel-actions">
                                <a class="button" href="{{ route('profile.edit') }}">Edit Profil</a>
                                @if (auth()->user()->isAdmin() && ! app()->environment('production'))
                                    <a class="button secondary" href="{{ route('backup.sqlite') }}">Backup SQLite</a>
                                @endif
                                <form action="{{ route('logout') }}" method="post" class="logout-form">
                                    @csrf
                                    <button class="button secondary" type="submit">Logout</button>
                                </form>
                            </div>
                        </div>
                    </details>
                    <button class="theme-toggle" type="button" id="theme-toggle" data-keep-text="true" aria-label="Aktifkan mode gelap" title="Aktifkan mode gelap">
                        <svg class="theme-icon theme-icon-sun" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="2"/>
                            <path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <svg class="theme-icon theme-icon-moon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M20.2 15.3A8.5 8.5 0 0 1 8.7 3.8 8.5 8.5 0 1 0 20.2 15.3Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            @else
                <span></span>
                <nav class="main-menu"></nav>
                <div class="profile-menu">
                    @unless (request()->routeIs('login'))
                        <a class="button" href="{{ route('login') }}">Login</a>
                    @endunless
                </div>
            @endauth
        </div>
    </header>
    <main>
        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert error">{{ $errors->first() }}</div>
        @endif
        @auth
            @unless (request()->routeIs('dashboard'))
                <div class="back-row no-print">
                    <button class="button secondary compact" type="button" onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ route('home') }}'">Kembali</button>
                </div>
            @endunless
        @endauth
        @yield('content')
    </main>
    @auth
        @if (session('show_login_summary'))
            <div class="session-modal-backdrop" data-session-summary>
                <section class="session-modal" role="dialog" aria-modal="true" aria-labelledby="session-summary-title">
                    <div class="session-modal-head">
                        <div>
                            <p class="muted" style="margin: 0 0 4px;">Ringkasan sesi baru</p>
                            <h2 id="session-summary-title">Selamat datang, {{ auth()->user()->name }}</h2>
                        </div>
                        <button class="button secondary compact" type="button" data-session-summary-close>Tutup</button>
                    </div>
                    <div class="session-summary-grid">
                        @forelse ($loginSummaryItems as $item)
                            <a class="session-summary-item" href="{{ $item['url'] }}">
                                <span>{{ $item['label'] }}</span>
                                <strong>{{ $item['count'] }}</strong>
                            </a>
                        @empty
                            <div class="session-summary-item">
                                <span>Tidak ada notifikasi penting saat ini</span>
                                <strong>0</strong>
                            </div>
                        @endforelse
                    </div>
                    <div class="actions" style="margin-top: 16px;">
                        <a class="button" href="{{ route('notifications.index') }}">Lihat Notifikasi</a>
                        @if (auth()->user()?->canReceiveStock() || auth()->user()?->canUseStock())
                            <a class="button secondary" href="{{ route('movements.create') }}">Catat Transaksi</a>
                        @endif
                    </div>
                </section>
            </div>
        @endif
    @endauth
    <div class="confirm-modal-backdrop" data-confirm-modal hidden>
        <section class="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title" aria-describedby="confirm-modal-message">
            <div class="confirm-modal-icon" aria-hidden="true">?</div>
            <div class="confirm-modal-copy">
                <h2 id="confirm-modal-title">Konfirmasi Tindakan</h2>
                <p id="confirm-modal-message"></p>
            </div>
            <div class="confirm-modal-actions">
                <button class="button secondary" type="button" data-confirm-cancel>Batal</button>
                <button class="button" type="button" data-confirm-accept>Ya, Lanjutkan</button>
            </div>
        </section>
    </div>
    <script src="/js/app.js?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>



@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Pusat Notifikasi</h2>
            <p class="muted" style="margin: 6px 0 0;">Informasi yang memerlukan perhatian sesuai dengan peran Anda.</p>
        </div>
    </div>

    <div class="grid notification-summary-grid">
        @foreach ($summaryItems as $summary)
            <a class="card metric metric-link" href="{{ $summary['url'] }}">
                <p class="muted">{{ $summary['label'] }}</p>
                <h3>{{ $summary['count'] }}</h3>
                <span>Lihat detail &rarr;</span>
            </a>
        @endforeach
    </div>

    <div class="page-head notification-list-head">
        <div>
            <h2>Detail Notifikasi</h2>
            <p class="muted" style="margin: 6px 0 0;">Diurutkan dari kejadian terbaru.</p>
        </div>
        <div class="notification-toolbar">
            <span class="badge pending">{{ $unreadCount }} belum dibaca</span>
            <form class="notification-filter-form" method="get" action="{{ route('notifications.index') }}">
                <label class="sr-only" for="q">Cari notifikasi</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari notifikasi...">
                <label class="sr-only" for="type">Jenis notifikasi</label>
                <select id="type" name="type">
                    <option value="all">Semua jenis</option>
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($typeFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="read">Status baca</label>
                <select id="read" name="read">
                    <option value="all" @selected($readFilter === 'all')>Semua status</option>
                    <option value="unread" @selected($readFilter === 'unread')>Belum dibaca</option>
                    <option value="read" @selected($readFilter === 'read')>Sudah dibaca</option>
                </select>
                <button class="button compact" type="submit">Terapkan</button>
                @if ($readFilter !== 'all' || $typeFilter !== 'all' || $search !== '')
                    <a class="button secondary compact" href="{{ route('notifications.index') }}">Reset</a>
                @endif
            </form>
            @if ($unreadCount > 0)
                <form class="notification-read-all-form" action="{{ route('notifications.read-all') }}" method="post">
                    @csrf
                    <button class="button secondary compact" type="submit">Tandai Semua Dibaca</button>
                </form>
            @endif
        </div>
    </div>

    <div class="notification-list">
        <div class="notification-list-columns" aria-hidden="true">
            <span>Waktu</span>
            <span>Jenis</span>
            <span>Informasi</span>
            <span>Status</span>
            <span>Buka</span>
        </div>
        @forelse ($notifications as $notification)
            <form class="notification-entry-form" action="{{ route('notifications.open', $notification['key']) }}" method="post">
                @csrf
                <button class="notification-item {{ $notification['is_read'] ? 'is-read' : 'is-unread' }}" type="submit" data-keep-text="true">
                    <time class="notification-time" datetime="{{ $notification['occurred_at']?->toIso8601String() }}">
                        <span>{{ $notification['occurred_at']?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                        <strong>{{ $notification['occurred_at']?->timezone('Asia/Jakarta')->format('H:i') }} WIB</strong>
                    </time>
                    <span class="notification-type">
                        <span class="notification-marker {{ $notification['status'] }}" aria-hidden="true"></span>
                        {{ $typeOptions->get($notification['type'], ucfirst(str_replace('-', ' ', $notification['type']))) }}
                    </span>
                    <span class="notification-content">
                        <span class="notification-title-row">
                            <strong>{{ $notification['title'] }}</strong>
                        </span>
                        <span class="notification-message">{{ $notification['message'] }}</span>
                    </span>
                    <span class="badge {{ $notification['is_read'] ? 'neutral' : 'pending' }} notification-read-status">
                        {{ $notification['is_read'] ? 'Dibaca' : 'Baru' }}
                    </span>
                    <span class="notification-open-arrow" aria-hidden="true">&rarr;</span>
                </button>
            </form>
        @empty
            <div class="card empty-state">
                <strong>Tidak ada notifikasi aktif</strong>
                <p>Semua kondisi yang memerlukan perhatian sudah ditindaklanjuti.</p>
            </div>
        @endforelse
    </div>
    {{ $notifications->links() }}
@endsection

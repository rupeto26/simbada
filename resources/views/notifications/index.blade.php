@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Pusat Notifikasi</h2>
            <p class="muted" style="margin: 6px 0 0;">Informasi yang memerlukan perhatian sesuai dengan peran Anda.</p>
        </div>
        @if ($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="post">
                @csrf
                <button class="button secondary" type="submit">Tandai Semua Dibaca</button>
            </form>
        @endif
    </div>

    <div class="grid notification-summary-grid">
        @foreach ($summaryItems as $summary)
            <a class="card metric metric-link" href="{{ $summary['url'] }}">
                <p class="muted">{{ $summary['label'] }}</p>
                <h3>{{ $summary['count'] }}</h3>
                <span>Lihat detail →</span>
            </a>
        @endforeach
    </div>

    <div class="page-head notification-list-head">
        <div>
            <h2>Detail Notifikasi</h2>
            <p class="muted" style="margin: 6px 0 0;">Diurutkan dari kejadian terbaru.</p>
        </div>
        <div class="actions">
            <span class="badge pending">{{ $unreadCount }} belum dibaca</span>
            <form method="get" action="{{ route('notifications.index') }}">
                <label class="sr-only" for="read">Status baca</label>
                <select id="read" name="read" onchange="this.form.requestSubmit()">
                    <option value="all" @selected($readFilter === 'all')>Semua</option>
                    <option value="unread" @selected($readFilter === 'unread')>Belum dibaca</option>
                    <option value="read" @selected($readFilter === 'read')>Sudah dibaca</option>
                </select>
            </form>
        </div>
    </div>

    <div class="notification-list">
        @forelse ($notifications as $notification)
            <article class="notification-item {{ $notification['is_read'] ? 'is-read' : 'is-unread' }}">
                <div class="notification-marker {{ $notification['status'] }}" aria-hidden="true"></div>
                <div class="notification-content">
                    <div class="notification-title-row">
                        <h3>{{ $notification['title'] }} <span class="badge {{ $notification['is_read'] ? 'role' : 'pending' }}">{{ $notification['is_read'] ? 'Sudah dibaca' : 'Baru' }}</span></h3>
                        <time datetime="{{ $notification['occurred_at']?->toIso8601String() }}">
                            {{ $notification['occurred_at']?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                        </time>
                    </div>
                    <p>{{ $notification['message'] }}</p>
                </div>
                <div class="notification-actions">
                    @if ($notification['is_read'])
                        <a class="button secondary compact" href="{{ $notification['url'] }}">{{ $notification['action_label'] }}</a>
                    @else
                        <form action="{{ route('notifications.open', $notification['key']) }}" method="post">
                            @csrf
                            <button class="button secondary compact" type="submit">{{ $notification['action_label'] }}</button>
                        </form>
                        <form action="{{ route('notifications.read', $notification['key']) }}" method="post">
                            @csrf
                            <button class="button compact" type="submit">Tandai Dibaca</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="card empty-state">
                <strong>Tidak ada notifikasi aktif</strong>
                <p>Semua kondisi yang memerlukan perhatian sudah ditindaklanjuti.</p>
            </div>
        @endforelse
    </div>
    {{ $notifications->links() }}
@endsection

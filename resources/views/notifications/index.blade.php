@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Notification Center</h2>
            <p class="muted" style="margin: 6px 0 0;">Ringkasan hal yang perlu perhatian.</p>
        </div>
    </div>

    <div class="grid">
        @if (auth()->user()->isAdmin())
            <div class="card metric">
                <p class="muted">User Menunggu</p>
                <h3>{{ $pendingUsers->count() }}</h3>
                <div class="actions" style="margin-top: 12px;"><a class="button secondary" href="{{ route('users.index') }}">Review User</a></div>
            </div>
            <div class="card metric">
                <p class="muted">Transaksi Menunggu</p>
                <h3>{{ $pendingMovements->count() }}</h3>
                <div class="actions" style="margin-top: 12px;"><a class="button secondary" href="{{ route('movements.index', ['status' => 'pending']) }}">Review Transaksi</a></div>
            </div>
        @endif
        @if (! auth()->user()->isPengguna())
            <div class="card metric">
                <p class="muted">Request Barang Menunggu</p>
                <h3>{{ $pendingItemRequests->count() }}</h3>
                <div class="actions" style="margin-top: 12px;"><a class="button secondary" href="{{ route('item-requests.index', ['status' => 'pending']) }}">Review Request</a></div>
            </div>
            <div class="card metric">
                <p class="muted">Stok Rendah</p>
                <h3>{{ $lowStockItems->count() }}</h3>
                <div class="actions" style="margin-top: 12px;"><a class="button secondary" href="{{ route('stock.index', ['status' => 'low']) }}">Lihat Stok</a></div>
            </div>
        @endif
    </div>

    @if (auth()->user()->isAdmin())
        <h2>Aktivitas Terbaru</h2>
        <div class="table-wrap">
            <table class="readable-table notification-log-table">
                <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Deskripsi</th></tr></thead>
                <tbody>
                    @forelse ($recentLogs as $log)
                        <tr><td>{{ $log->created_at->format('d M Y H:i') }}</td><td>{{ $log->user?->name ?? 'System' }}</td><td><span class="badge role">{{ $log->action }}</span></td><td>{{ $log->description }}</td></tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><strong>Belum ada aktivitas</strong><p>Audit log terbaru akan tampil di sini.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection

@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Pengajuan Barang</h2>
            <p class="muted page-subtitle">Ajukan kebutuhan barang yang belum tersedia atau membutuhkan spesifikasi berbeda.</p>
        </div>
        <a class="button" href="{{ route('item-requests.create') }}">Buat Pengajuan</a>
    </div>

    <form method="get" class="filter-form">
        <div class="row">
            <div>
                <label for="search">Cari Pengajuan</label>
                <input id="search" name="search" value="{{ request('search') }}" placeholder="Nama barang, merk, spesifikasi">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                    <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    <option value="fulfilled" @selected(request('status') === 'fulfilled')>Terpenuhi</option>
                </select>
            </div>
        </div>
        <div class="actions" style="margin-top: 14px;">
            <button class="button" type="submit">Terapkan Filter</button>
            <a class="button secondary" href="{{ route('item-requests.index') }}">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="action-table item-request-table">
            <thead><tr><th>Tanggal</th><th>Barang Diminta</th><th>Jumlah</th><th>Pemohon</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($requests as $itemRequest)
                    <tr>
                        <td>{{ $itemRequest->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</td>
                        <td>
                            <strong>{{ $itemRequest->requested_name }}</strong>
                            <div class="muted">{{ $itemRequest->specification ?: '-' }}</div>
                        </td>
                        <td>{{ $itemRequest->quantity }} {{ $itemRequest->unit }}</td>
                        <td>{{ $itemRequest->user?->name ?? '-' }}</td>
                        <td><span class="badge {{ $itemRequest->status }}"><x-status-text :status="$itemRequest->status" /></span></td>
                        <td class="actions"><x-icon-action :href="route('item-requests.show', $itemRequest)" label="Detail pengajuan" icon="detail" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><strong>Belum ada pengajuan</strong><p>Pengajuan barang baru akan muncul di sini.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $requests->links() }}
@endsection

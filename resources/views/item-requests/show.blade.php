@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Detail Pengajuan Barang</h2>
            <p class="muted page-subtitle">{{ $itemRequest->requested_name }}</p>
        </div>
        <a class="button secondary" href="{{ route('item-requests.index') }}">Daftar Pengajuan</a>
    </div>

    <div class="detail-summary-grid">
        <div class="card detail-summary-card"><p class="muted">Status</p><strong><span class="badge {{ $itemRequest->status }}"><x-status-text :status="$itemRequest->status" /></span></strong></div>
        <div class="card detail-summary-card"><p class="muted">Jumlah</p><strong>{{ $itemRequest->quantity }} {{ $itemRequest->unit }}</strong></div>
        <div class="card detail-summary-card"><p class="muted">Pemohon</p><strong>{{ $itemRequest->user?->name ?? '-' }}</strong></div>
        <div class="card detail-summary-card"><p class="muted">Tanggal Dibutuhkan</p><strong>{{ $itemRequest->needed_date?->format('d M Y') ?? 'Belum ditentukan' }}</strong></div>
    </div>

    <div class="card detail-panel">
        <div class="section-head"><div><h3>Informasi Pengajuan</h3><p class="muted">Rincian barang dan tindak lanjut pengajuan.</p></div></div>
        <div class="detail-table-wrap">
        <table class="detail-data-table">
            <tbody>
                <tr><th>Barang Diminta</th><td>{{ $itemRequest->requested_name }}</td></tr>
                <tr><th>Spesifikasi/Merk</th><td>{{ $itemRequest->specification ?: '-' }}</td></tr>
                <tr><th>Keperluan</th><td>{{ $itemRequest->purpose ?: '-' }}</td></tr>
                <tr><th>Catatan Admin/Pengelola</th><td>{{ $itemRequest->admin_notes ?: '-' }}</td></tr>
                <tr>
                    <th>Direview Oleh</th>
                    <td>
                        <strong>{{ $itemRequest->reviewer?->name ?? '-' }}</strong>
                        @if ($itemRequest->reviewed_at)
                            <span class="table-cell-meta">Waktu peninjauan: {{ $itemRequest->reviewed_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>

    @if ((auth()->user()->isAdmin() || auth()->user()->isPengelola()) && in_array($itemRequest->status, ['pending', 'approved'], true))
        <form class="review-panel" action="{{ route('item-requests.review', $itemRequest) }}" method="post">
            @csrf
            <div class="section-head"><div><h3>Tinjau Pengajuan</h3><p class="muted">Tambahkan catatan sebelum menentukan tindak lanjut.</p></div></div>
            <label for="admin_notes">Catatan Tindak Lanjut</label>
            <textarea id="admin_notes" name="admin_notes" placeholder="Contoh: akan dicarikan merk sesuai, atau dibuat master barang baru.">{{ old('admin_notes', $itemRequest->admin_notes) }}</textarea>
            <div class="actions form-actions">
                <button class="button secondary compact" type="submit" name="status" value="{{ $itemRequest->status }}">Simpan Catatan</button>
                @if ($itemRequest->status === 'pending')
                    <button class="button compact" type="submit" name="status" value="approved" data-confirm="Setujui pengajuan barang ini?">Setujui Pengajuan</button>
                    <button class="button danger compact" type="submit" name="status" value="rejected" data-confirm="Tolak pengajuan barang ini? Keputusan ini tidak dapat diubah kembali." data-confirm-danger>Tolak Pengajuan</button>
                @else
                    <button class="button compact" type="submit" name="status" value="fulfilled" data-confirm="Tandai pengajuan ini sudah terpenuhi? Status tidak dapat diubah kembali.">Tandai Terpenuhi</button>
                @endif
                @if (auth()->user()->isAdmin())
                    <a class="button secondary compact" href="{{ route('items.create') }}">Buat Master Barang</a>
                @endif
            </div>
        </form>
    @elseif ((auth()->user()->isAdmin() || auth()->user()->isPengelola()) && in_array($itemRequest->status, ['rejected', 'fulfilled'], true))
        <div class="alert success" style="margin-top: 18px;">
            Status pengajuan ini sudah final dan tidak dapat diubah kembali.
        </div>
    @endif
@endsection

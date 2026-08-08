@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Detail Request Barang</h2>
            <p class="muted" style="margin: 6px 0 0;">{{ $itemRequest->requested_name }}</p>
        </div>
        <a class="button secondary" href="{{ route('item-requests.index') }}">Daftar Request</a>
    </div>

    <div class="grid">
        <div class="card"><p class="muted">Status</p><h3><span class="badge {{ $itemRequest->status }}"><x-status-text :status="$itemRequest->status" /></span></h3></div>
        <div class="card"><p class="muted">Jumlah</p><h3>{{ $itemRequest->quantity }} {{ $itemRequest->unit }}</h3></div>
        <div class="card"><p class="muted">Pemohon</p><h3>{{ $itemRequest->user?->name ?? '-' }}</h3></div>
        <div class="card"><p class="muted">Tanggal Dibutuhkan</p><h3>{{ $itemRequest->needed_date?->format('d M Y') ?? '-' }}</h3></div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <table>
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
                            <span class="table-cell-meta">Waktu review: {{ $itemRequest->reviewed_at->format('d M Y H:i') }} WIB</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    @if ((auth()->user()->isAdmin() || auth()->user()->isPengelola()) && in_array($itemRequest->status, ['pending', 'approved'], true))
        <h2>Review Request</h2>
        <form action="{{ route('item-requests.review', $itemRequest) }}" method="post">
            @csrf
            <label for="admin_notes">Catatan Tindak Lanjut</label>
            <textarea id="admin_notes" name="admin_notes" placeholder="Contoh: akan dicarikan merk sesuai, atau dibuat master barang baru.">{{ old('admin_notes', $itemRequest->admin_notes) }}</textarea>
            <div class="actions" style="margin-top: 16px;">
                <button class="button secondary" type="submit" name="status" value="{{ $itemRequest->status }}">Simpan Catatan</button>
                @if ($itemRequest->status === 'pending')
                    <button class="button" type="submit" name="status" value="approved" onclick="return confirm('Setujui request barang ini?')">Setujui Request</button>
                    <button class="button danger" type="submit" name="status" value="rejected" onclick="return confirm('Tolak request barang ini? Keputusan ini tidak dapat diubah kembali.')">Tolak Request</button>
                @else
                    <button class="button" type="submit" name="status" value="fulfilled" onclick="return confirm('Tandai request ini sudah terpenuhi? Status tidak dapat diubah kembali.')">Tandai Terpenuhi</button>
                @endif
                @if (auth()->user()->isAdmin())
                    <a class="button secondary" href="{{ route('items.create') }}">Buat Master Barang</a>
                @endif
            </div>
        </form>
    @elseif ((auth()->user()->isAdmin() || auth()->user()->isPengelola()) && in_array($itemRequest->status, ['rejected', 'fulfilled'], true))
        <div class="alert success" style="margin-top: 18px;">
            Status request ini sudah final dan tidak dapat diubah kembali.
        </div>
    @endif
@endsection

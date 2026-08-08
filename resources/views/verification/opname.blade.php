@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Validasi Stock Opname</h2>
            <p class="muted" style="margin: 6px 0 0;">Hasil scan QR bukti stock opname.</p>
        </div>
        <a class="button secondary" href="{{ route('stock-opnames.receipt', $opname) }}">Lihat Bukti</a>
    </div>
    <div class="card">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <p class="muted">Status Verifikasi</p>
                <h3><span class="badge {{ $opname->isVerified() ? 'ok' : 'pending' }}">{{ $opname->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span></h3>
            </div>
            @if (! $opname->isVerified())
                <form action="{{ route('verify.opname.store', $opname) }}" method="post" class="logout-form">
                    @csrf
                    <button class="button" type="submit">Verifikasi Sekarang</button>
                </form>
            @endif
        </div>
        <div class="grid" style="margin-top: 16px;">
            <div><p class="muted">Tanggal</p><strong>{{ $opname->opname_date->format('d M Y') }}</strong></div>
            <div><p class="muted">Petugas</p><strong>{{ $opname->user?->name ?? '-' }}</strong></div>
            <div><p class="muted">Stok Sistem</p><strong>{{ $opname->system_stock }}</strong></div>
            <div><p class="muted">Stok Aktual</p><strong>{{ $opname->actual_stock }}</strong></div>
        </div>
        <h2>Barang</h2>
        <table>
            <tbody>
                <tr><th>Kode</th><td>{{ $opname->item?->code }}</td></tr>
                <tr><th>Nama</th><td>{{ $opname->item?->name }}</td></tr>
                <tr><th>Selisih</th><td>{{ $opname->difference }} {{ $opname->item?->unit }}</td></tr>
                <tr><th>Lokasi</th><td>{{ $opname->item?->location?->name ?? '-' }}</td></tr>
                <tr>
                    <th>Diverifikasi Oleh</th>
                    <td>
                        <strong>{{ $opname->verifier?->name ?? '-' }}</strong>
                        @if ($opname->verified_at)
                            <span class="table-cell-meta">Waktu verifikasi: {{ $opname->verified_at->format('d M Y H:i') }} WIB</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection

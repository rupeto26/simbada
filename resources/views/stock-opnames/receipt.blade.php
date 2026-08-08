@extends('layouts.app')

@section('content')
    <div class="page-head no-print">
        <h2>Bukti Stock Opname</h2>
        <div class="actions">
            <a class="button secondary" href="{{ $verificationUrl }}">Validasi QR</a>
            <button class="button" type="button" onclick="window.print()">Cetak Bukti</button>
        </div>
    </div>
    <div class="card" style="max-width: 720px; margin: 24px auto;">
        <div class="actions" style="justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 16px; margin-bottom: 16px;">
            <div>
                <h2 style="margin: 0;">SIMBADA-SKP</h2>
                <p class="muted">Bukti stock opname barang</p>
            </div>
            <span class="badge {{ $opname->isVerified() ? 'ok' : 'pending' }}">{{ $opname->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>
        </div>
        <div class="grid">
            <div><p class="muted">Tanggal</p><strong>{{ $opname->opname_date->format('d M Y') }}</strong></div>
            <div><p class="muted">Petugas</p><strong>{{ $opname->user?->name ?? '-' }}</strong></div>
            <div><p class="muted">Penyesuaian</p><strong>{{ $opname->apply_adjustment ? 'Diterapkan' : 'Tidak diterapkan' }}</strong></div>
            <div><p class="muted">Selisih</p><strong>{{ $opname->difference }}</strong></div>
        </div>
        <h2>Detail Barang</h2>
        <table>
            <tbody>
                <tr><th>Kode</th><td>{{ $opname->item?->code }}</td></tr>
                <tr><th>Barang</th><td>{{ $opname->item?->name }}</td></tr>
                <tr><th>Kategori</th><td>{{ $opname->item?->category?->name ?? '-' }}</td></tr>
                <tr><th>Lokasi/Unit Kerja</th><td>{{ $opname->location?->name ?? $opname->item?->location?->name ?? '-' }}</td></tr>
                <tr><th>Stok Sistem</th><td>{{ $opname->system_stock }} {{ $opname->item?->unit }}</td></tr>
                <tr><th>Stok Aktual</th><td>{{ $opname->actual_stock }} {{ $opname->item?->unit }}</td></tr>
                <tr>
                    <th>Verifikator</th>
                    <td>
                        <strong>{{ $opname->verifier?->name ?? '-' }}</strong>
                        @if ($opname->verified_at)
                            <span class="table-cell-meta">Waktu verifikasi: {{ $opname->verified_at->format('d M Y H:i') }} WIB</span>
                        @endif
                    </td>
                </tr>
                <tr><th>Catatan</th><td>{{ $opname->notes ?? '-' }}</td></tr>
            </tbody>
        </table>
        <div class="actions" style="justify-content: space-between; align-items: center; margin-top: 18px;">
            <div>
                <p class="muted">Scan QR untuk validasi stock opname</p>
                <strong style="word-break: break-all;">{{ $verificationUrl }}</strong>
            </div>
            <div aria-label="QR Code validasi stock opname">{!! $qrSvg !!}</div>
        </div>
    </div>
@endsection

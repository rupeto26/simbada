@extends('layouts.app')

@section('content')
    <div class="page-head no-print">
        <h2>Bukti Transaksi</h2>
        <div class="actions">
            <a class="button secondary" href="{{ $verificationUrl }}">Validasi QR</a>
            <button class="button" type="button" onclick="window.print()">Cetak Bukti</button>
        </div>
    </div>
    <div class="card" style="max-width: 720px; margin: 24px auto;">
        <div class="actions" style="justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 16px; margin-bottom: 16px;">
            <div>
                <h2 style="margin: 0;">SIMBADA-SEKOPER</h2>
                <p class="muted">Bukti transaksi keluar masuk barang</p>
            </div>
            <div class="actions">
                <span class="badge {{ $movement->status }}">{{ ucfirst($movement->status) }}</span>
                <span class="badge {{ $movement->isVerified() ? 'ok' : 'pending' }}">{{ $movement->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>
            </div>
        </div>
        <div class="grid">
            <div><p class="muted">Tanggal</p><strong>{{ $movement->movement_date->format('d M Y') }}</strong></div>
            <div><p class="muted">Tipe</p><strong>{{ $movement->type === 'in' ? 'Barang Masuk' : 'Barang Keluar' }}</strong></div>
            <div><p class="muted">Referensi</p><strong>{{ $movement->reference ?? '-' }}</strong></div>
            <div><p class="muted">User</p><strong>{{ $movement->user?->name ?? '-' }}</strong></div>
        </div>
        <h2>Detail Barang</h2>
        <table>
            <tbody>
                <tr><th>Kode</th><td>{{ $movement->item?->code }}</td></tr>
                <tr><th>Barang</th><td>{{ $movement->item?->name }}</td></tr>
                <tr><th>Kategori</th><td>{{ $movement->item?->category?->name ?? '-' }}</td></tr>
                <tr><th>Lokasi/Unit Kerja</th><td>{{ $movement->location?->name ?? $movement->item?->location?->name ?? '-' }}</td></tr>
                <tr><th>Jumlah Input</th><td>{{ $movement->input_quantity ?? $movement->quantity }} {{ $movement->input_unit ?? $movement->item?->unit }}</td></tr>
                <tr><th>Jumlah Stok</th><td>{{ $movement->quantity }} {{ $movement->item?->unit }} @if (($movement->unit_conversion ?? 1) > 1) <span class="muted">({{ $movement->input_quantity }} x {{ $movement->unit_conversion }})</span> @endif</td></tr>
                <tr><th>Stok Lokasi</th><td>{{ $movement->stock_before }} ke {{ $movement->stock_after }}</td></tr>
                <tr><th>Approver</th><td>{{ $movement->approver?->name ?? '-' }}</td></tr>
                <tr><th>Verifikator</th><td>{{ $movement->verifier?->name ?? '-' }} @if($movement->verified_at) ({{ $movement->verified_at->format('d M Y H:i') }}) @endif</td></tr>
                <tr><th>Catatan</th><td>{{ $movement->notes ?? '-' }}</td></tr>
            </tbody>
        </table>
        <div class="actions" style="justify-content: space-between; align-items: center; margin-top: 18px;">
            <div>
                <p class="muted">Scan QR untuk validasi pengambilan/penyerahan barang</p>
                <strong style="word-break: break-all;">{{ $verificationUrl }}</strong>
            </div>
            <div aria-label="QR Code validasi transaksi">{!! $qrSvg !!}</div>
        </div>
    </div>
@endsection

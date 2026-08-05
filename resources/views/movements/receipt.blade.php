@extends('layouts.app')

@section('content')
    <style media="print">
        @page { size: 80mm auto; margin: 0; }
    </style>
    <div class="page-head no-print">
        <h2>Bukti Transaksi</h2>
        <div class="actions">
            <a class="button secondary" href="{{ $verificationUrl }}">Validasi QR</a>
            <button class="button" type="button" onclick="window.print()">Cetak Struk</button>
        </div>
    </div>
    <article class="thermal-receipt">
        <header class="thermal-header">
            <strong>SIMBADA-SKP</strong>
            <span>Sistem Informasi Manajemen Barang Persediaan</span>
            <span>BUKTI TRANSAKSI BARANG</span>
        </header>

        <div class="thermal-divider"></div>

        <dl class="thermal-meta">
            <div><dt>No. Transaksi</dt><dd>#{{ str_pad((string) $movement->id, 6, '0', STR_PAD_LEFT) }}</dd></div>
            <div><dt>Tanggal</dt><dd>{{ $movement->movement_date->format('d/m/Y') }}</dd></div>
            <div><dt>Tipe</dt><dd>{{ $movement->type === 'in' ? 'Barang Masuk' : 'Barang Keluar' }}</dd></div>
            <div><dt>Referensi</dt><dd>{{ $movement->reference ?? '-' }}</dd></div>
            <div><dt>Status</dt><dd>{{ ucfirst($movement->status) }}</dd></div>
            <div><dt>Verifikasi</dt><dd>{{ $movement->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</dd></div>
        </dl>

        <div class="thermal-divider"></div>

        <section class="thermal-item">
            <span class="thermal-label">BARANG</span>
            <strong>{{ $movement->item?->name ?? '-' }}</strong>
            <span>{{ $movement->item?->code ?? '-' }}</span>
            <span>{{ $movement->item?->category?->name ?? '-' }}</span>
            <span>{{ $movement->location?->name ?? $movement->item?->location?->name ?? '-' }}</span>
        </section>

        <div class="thermal-divider"></div>

        <dl class="thermal-meta thermal-totals">
            <div><dt>Jumlah Input</dt><dd>{{ $movement->input_quantity ?? $movement->quantity }} {{ $movement->input_unit ?? $movement->item?->unit }}</dd></div>
            <div>
                <dt>Jumlah Stok</dt>
                <dd>{{ $movement->quantity }} {{ $movement->item?->unit }}@if (($movement->unit_conversion ?? 1) > 1) ({{ $movement->input_quantity }} x {{ $movement->unit_conversion }})@endif</dd>
            </div>
            <div><dt>Stok Lokasi</dt><dd>{{ $movement->stock_before }} → {{ $movement->stock_after }}</dd></div>
        </dl>

        <div class="thermal-divider"></div>

        <dl class="thermal-meta">
            <div><dt>Petugas</dt><dd>{{ $movement->user?->name ?? '-' }}</dd></div>
            <div><dt>Approver</dt><dd>{{ $movement->approver?->name ?? '-' }}</dd></div>
            <div><dt>Verifikator</dt><dd>{{ $movement->verifier?->name ?? '-' }}</dd></div>
            @if (filled($movement->notes))
                <div class="thermal-notes"><dt>Catatan</dt><dd>{{ $movement->notes }}</dd></div>
            @endif
        </dl>

        <div class="thermal-divider"></div>

        <div class="thermal-qr" aria-label="QR Code validasi transaksi">
            {!! $qrSvg !!}
            <span>Scan untuk validasi transaksi</span>
        </div>

        <footer class="thermal-footer">
            <span>Dicetak {{ now()->format('d/m/Y H:i') }}</span>
            <strong>Terima kasih</strong>
        </footer>
    </article>
@endsection

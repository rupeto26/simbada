@extends('layouts.app')

@section('content')
    <style media="print">@page { size: 80mm auto; margin: 0; }</style>

    <div class="page-head no-print">
        <div>
            <h2>Bukti Stok Opname</h2>
            <p class="muted receipt-subtitle">Bukti lengkap hasil pencocokan dan penyesuaian stok barang.</p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('stock-opnames.index') }}">Kembali</a>
            <a class="button secondary" href="{{ $verificationUrl }}"><x-button-icon icon="scan" />Validasi QR</a>
            <button class="button" type="button" onclick="window.print()"><x-button-icon icon="print" />Cetak Tiket</button>
        </div>
    </div>

    <article class="receipt-detail no-print">
        <header class="receipt-detail-head">
            <div>
                <span class="receipt-eyebrow">SIMBADA-SKP &middot; STOCK OPNAME</span>
                <h3>{{ $opname->item?->name ?? '-' }}</h3>
                <p>{{ $opname->item?->code ?? '-' }}</p>
            </div>
            <div class="receipt-number">
                <span>No. Opname</span>
                <strong>#{{ $opname->opnameNumber() }}</strong>
            </div>
        </header>

        <div class="receipt-statuses">
            <span class="badge role">Stok Opname</span>
            <span class="badge {{ $opname->apply_adjustment ? 'approved' : 'pending' }}">{{ $opname->apply_adjustment ? 'Penyesuaian diterapkan' : 'Tanpa penyesuaian' }}</span>
            <span class="badge {{ $opname->isVerified() ? 'ok' : 'pending' }}">{{ $opname->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>
        </div>

        <section class="receipt-detail-grid">
            <div>
                <span>Waktu Stok Opname</span>
                <strong>{{ $opname->opname_date->format('d M Y') }} {{ $opname->created_at->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</strong>
            </div>
            <div><span>Petugas</span><strong>{{ $opname->user?->name ?? '-' }}</strong></div>
            <div><span>Kategori</span><strong>{{ $opname->item?->category?->name ?? '-' }}</strong></div>
            <div><span>Lokasi/Unit Kerja</span><strong>{{ $opname->location?->name ?? $opname->item?->location?->name ?? '-' }}</strong></div>
            <div><span>Stok Sistem</span><strong>{{ $opname->system_stock }} {{ $opname->item?->unit }}</strong></div>
            <div><span>Stok Aktual</span><strong>{{ $opname->actual_stock }} {{ $opname->item?->unit }}</strong></div>
            <div><span>Selisih</span><strong>{{ $opname->difference > 0 ? '+' : '' }}{{ $opname->difference }} {{ $opname->item?->unit }}</strong></div>
            <div><span>Penyesuaian</span><strong>{{ $opname->apply_adjustment ? 'Diterapkan ke stok' : 'Tidak diterapkan' }}</strong></div>
            <div>
                <span>Verifikator</span>
                <strong>{{ $opname->verifier?->name ?? '-' }}</strong>
                @if ($opname->verified_at)
                    <small class="table-cell-meta">{{ $opname->verified_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small>
                @endif
            </div>
            <div><span>Status Verifikasi</span><strong>{{ $opname->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</strong></div>
            @if (filled($opname->notes))
                <div class="receipt-detail-wide"><span>Catatan</span><strong>{{ $opname->notes }}</strong></div>
            @endif
        </section>

        <aside class="receipt-verification">
            <div>{!! $qrSvg !!}</div>
            <div><strong>QR Verifikasi</strong><p>Perlihatkan bukti ini kepada verifikator atau pindai QR untuk memeriksa status stok opname.</p></div>
        </aside>
    </article>

    <article class="boarding-pass print-only">
        <header class="boarding-head">
            <div><strong>SIMBADA-SKP</strong><span>STOCK OPNAME PASS</span></div>
            <b>O</b>
        </header>
        <div class="boarding-officer">
            <small>PETUGAS STOCK OPNAME</small>
            <strong>{{ $opname->user?->name ?? '-' }}</strong>
            <span>Pemeriksaan persediaan fisik</span>
        </div>
        <div class="boarding-info">
            <div><small>NO. OPNAME</small><strong>#{{ $opname->opnameNumber() }}</strong></div>
            <div><small>WAKTU OPNAME</small><strong>{{ $opname->opname_date->format('d/m/Y') }} {{ $opname->created_at->timezone('Asia/Jakarta')->format('H:i:s') }}</strong></div>
            <div><small>PENYESUAIAN</small><strong>{{ $opname->apply_adjustment ? 'DITERAPKAN' : 'TIDAK' }}</strong></div>
            <div><small>VALIDASI</small><strong>{{ $opname->isVerified() ? 'VALID' : 'BELUM' }}</strong></div>
        </div>
        <section class="boarding-item">
            <small>BARANG</small><strong>{{ $opname->item?->name ?? '-' }}</strong>
            <span>KODE BARANG &middot; {{ $opname->item?->code ?? '-' }}</span>
            <dl>
                <div><dt>Lokasi</dt><dd>{{ $opname->location?->name ?? $opname->item?->location?->name ?? '-' }}</dd></div>
                <div><dt>Stok Sistem</dt><dd>{{ $opname->system_stock }} {{ $opname->item?->unit }}</dd></div>
                <div><dt>Stok Aktual</dt><dd>{{ $opname->actual_stock }} {{ $opname->item?->unit }}</dd></div>
                <div><dt>Selisih</dt><dd>{{ $opname->difference > 0 ? '+' : '' }}{{ $opname->difference }} {{ $opname->item?->unit }}</dd></div>
            </dl>
        </section>
        <section class="boarding-gate">
            <div class="boarding-qr">{!! $qrSvg !!}</div>
            <div><small>PINDAI UNTUK PERIKSA</small><strong>VALIDASI OPNAME</strong><span>Tunjukkan tiket ini kepada verifikator</span></div>
        </section>
        <footer>SIMBADA-SKP &middot; Dicetak {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</footer>
    </article>
@endsection

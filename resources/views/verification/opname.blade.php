@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Validasi Stock Opname</h2>
            <p class="muted page-subtitle">Pemeriksaan QR dan status hasil pencocokan stok.</p>
        </div>
        <a class="button secondary" href="{{ route('stock-opnames.receipt', $opname) }}">Lihat Bukti</a>
    </div>

    <div class="public-verification">
        <section class="verification-card">
            <header class="verification-head">
                <div>
                    <span class="verification-brand">SIMBADA-SKP</span>
                    <h2>Stock Opname</h2>
                    <p>#{{ $opname->opnameNumber() }}</p>
                </div>
                <span class="verification-seal {{ $opname->isVerified() ? 'ok' : 'pending' }}">{{ $opname->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>
            </header>

            <div class="verification-summary {{ $opname->isVerified() ? 'ok' : 'pending' }}">
                <strong>{{ $opname->isVerified() ? 'Stock Opname Terverifikasi' : 'Menunggu Verifikasi' }}</strong>
                <p>{{ $opname->isVerified() ? 'Hasil pemeriksaan fisik telah diverifikasi oleh petugas berwenang.' : 'Data tercatat dan masih menunggu pemeriksaan oleh verifikator.' }}</p>
            </div>

            <dl class="verification-fields">
                <div class="verification-cell"><dt>Waktu Stock Opname</dt><dd>{{ $opname->opname_date->format('d M Y') }} {{ $opname->created_at->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</dd></div>
                <div class="verification-cell"><dt>Lokasi/Unit Kerja</dt><dd>{{ $opname->location?->name ?? $opname->item?->location?->name ?? '-' }}</dd></div>
                <div class="verification-cell verification-item">
                    <div class="verification-item-name"><dt>Barang</dt><dd>{{ $opname->item?->name ?? '-' }}</dd></div>
                    <div class="verification-item-quantity"><dt>Kode Barang</dt><dd>{{ $opname->item?->code ?? '-' }}</dd></div>
                </div>
                <div class="verification-cell"><dt>Stok Sistem</dt><dd>{{ $opname->system_stock }} {{ $opname->item?->unit }}</dd></div>
                <div class="verification-cell"><dt>Stok Aktual</dt><dd>{{ $opname->actual_stock }} {{ $opname->item?->unit }}</dd></div>
                <div class="verification-cell"><dt>Selisih</dt><dd>{{ $opname->difference > 0 ? '+' : '' }}{{ $opname->difference }} {{ $opname->item?->unit }}</dd></div>
                <div class="verification-cell"><dt>Penyesuaian</dt><dd>{{ $opname->apply_adjustment ? 'Diterapkan ke stok' : 'Tidak diterapkan' }}</dd></div>
                @if ($opname->verified_at)
                    <div class="verification-cell verification-wide"><dt>Waktu Verifikasi</dt><dd>{{ $opname->verified_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB oleh {{ $opname->verifier?->name ?? '-' }}</dd></div>
                @endif
            </dl>

            <footer class="verification-footer">
                @if (! $opname->isVerified())
                    <form action="{{ route('verify.opname.store', $opname) }}" method="post" class="logout-form">
                        @csrf
                        <button class="button" type="submit">Verifikasi Stock Opname</button>
                    </form>
                @else
                    <p>Dokumen sudah diverifikasi dan tidak memerlukan tindakan lanjutan.</p>
                @endif
            </footer>
        </section>
    </div>
@endsection

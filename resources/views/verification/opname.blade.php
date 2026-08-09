@extends('layouts.app')

@section('meta')
    <meta name="robots" content="noindex, nofollow, noarchive">
@endsection

@section('content')
    <div class="public-verification">
        <section class="verification-card">
            <header class="verification-head">
                <div>
                    <span class="verification-brand">SIMBADA-SKP</span>
                    <h2>Validasi Stok Opname</h2>
                    <p>Pemeriksaan keaslian bukti pencocokan stok persediaan.</p>
                </div>
            </header>

            <div class="verification-summary {{ $validationState['class'] }}">
                <strong>{{ $validationState['label'] }}</strong>
                <p>{{ $validationState['description'] }}</p>
            </div>

            <dl class="verification-fields">
                <div class="verification-cell"><dt>No. Stok Opname</dt><dd>#{{ $opname->opnameNumber() }}</dd></div>
                <div class="verification-cell"><dt>Waktu Stok Opname</dt><dd>{{ $opname->opname_date->format('d M Y') }} {{ $opname->created_at->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</dd></div>
                <div class="verification-cell verification-item">
                    <div class="verification-item-name"><dt>Barang</dt><dd>{{ $opname->item?->name ?? '-' }}</dd></div>
                    <div class="verification-item-quantity"><dt>Kode Barang</dt><dd>{{ $opname->item?->code ?? '-' }}</dd></div>
                </div>
                <div class="verification-cell"><dt>Stok Sistem</dt><dd>{{ $opname->system_stock }} {{ $opname->item?->unit }}</dd></div>
                <div class="verification-cell"><dt>Stok Aktual</dt><dd>{{ $opname->actual_stock }} {{ $opname->item?->unit }}</dd></div>
                <div class="verification-cell"><dt>Selisih</dt><dd>{{ $opname->difference > 0 ? '+' : '' }}{{ $opname->difference }} {{ $opname->item?->unit }}</dd></div>
                <div class="verification-cell"><dt>Penyesuaian</dt><dd>{{ $opname->apply_adjustment ? 'Diterapkan ke stok' : 'Tidak diterapkan' }}</dd></div>
                @if ($opname->verified_at)
                    <div class="verification-cell verification-wide"><dt>Waktu Verifikasi</dt><dd>{{ $opname->verified_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div>
                @endif
            </dl>

            <div class="verification-fingerprint">
                <span>Fingerprint Dokumen</span>
                <code>{{ $opname->documentFingerprint() }}</code>
                <small>Diterbitkan {{ $opname->document_issued_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small>
            </div>

            <footer class="verification-footer">
                <p>Halaman ini hanya memastikan keaslian bukti. Informasi internal dan identitas petugas sengaja tidak ditampilkan.</p>
                @auth
                    @if (auth()->user()->canVerifyStockActivity())
                        <div class="actions">
                            @if (! $opname->isVerified() && $integrityValid)
                                <form action="{{ route('verify.opname.store', $opname) }}" method="post" class="logout-form">
                                    @csrf
                                    <button class="button" type="submit" data-confirm="Verifikasi dokumen stok opname ini? Status verifikasi tidak dapat dibatalkan.">Verifikasi Stok Opname</button>
                                </form>
                            @endif
                            <a class="button secondary" href="{{ route('stock-opnames.receipt', $opname) }}">Lihat Detail Internal</a>
                        </div>
                    @endif
                @else
                    <a class="button secondary" href="{{ route('login') }}">Masuk sebagai Verifikator</a>
                @endauth
            </footer>
        </section>
    </div>
@endsection

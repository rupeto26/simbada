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
                    <h2>Validasi Transaksi</h2>
                    <p>Pemeriksaan keaslian bukti transaksi persediaan.</p>
                </div>
            </header>

            <div class="verification-summary {{ $validationState['class'] }}">
                <strong>{{ $validationState['label'] }}</strong>
                <p>{{ $validationState['description'] }}</p>
            </div>

            <dl class="verification-fields">
                <div class="verification-cell"><dt>No. Transaksi</dt><dd>#{{ $movement->transactionNumber() }}</dd></div>
                <div class="verification-cell"><dt>Waktu Transaksi</dt><dd>{{ $movement->movement_date->format('d M Y') }} {{ $movement->created_at->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</dd></div>
                <div class="verification-cell verification-item">
                    <div class="verification-item-name">
                        <dt>Barang</dt>
                        <dd>{{ $movement->item?->name ?? '-' }}</dd>
                    </div>
                    <div class="verification-item-quantity">
                        <dt>Jumlah</dt>
                        <dd>{{ $movement->input_quantity ?? $movement->quantity }} {{ $movement->input_unit ?? $movement->item?->unit }}</dd>
                    </div>
                </div>
                <div class="verification-cell {{ $movement->verified_at ? '' : 'verification-wide' }}"><dt>Tipe</dt><dd>{{ $movement->type === 'in' ? 'Barang Masuk' : 'Barang Keluar' }}</dd></div>
                @if ($movement->isCorrection())
                    <div class="verification-cell"><dt>Mengoreksi</dt><dd>#{{ $movement->originalMovement?->transactionNumber() }}</dd></div>
                @elseif ($movement->correctionMovement)
                    <div class="verification-cell"><dt>Dikoreksi Oleh</dt><dd>#{{ $movement->correctionMovement->transactionNumber() }}</dd></div>
                @endif
                @if ($movement->verified_at)
                    <div class="verification-cell"><dt>Waktu Verifikasi</dt><dd>{{ $movement->verified_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div>
                @endif
            </dl>

            <div class="verification-fingerprint">
                <span>Fingerprint Dokumen</span>
                <code>{{ $movement->documentFingerprint() }}</code>
                <small>Diterbitkan {{ $movement->document_issued_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small>
            </div>

            <footer class="verification-footer">
                <p>Halaman ini hanya memastikan keaslian bukti. Informasi internal dan identitas petugas sengaja tidak ditampilkan.</p>
                @auth
                    @if (auth()->user()->canVerifyStockActivity())
                        <div class="actions">
                            @if (! $movement->isVerified() && $movement->status === 'approved' && ! $movement->correctionMovement && $integrityValid)
                                <form action="{{ route('verify.movement.store', $movement) }}" method="post" class="logout-form">
                                    @csrf
                                    <button class="button" type="submit">Verifikasi Transaksi</button>
                                </form>
                            @endif
                            <a class="button secondary" href="{{ route('movements.receipt', $movement) }}">Lihat Detail Internal</a>
                        </div>
                    @endif
                @else
                    <a class="button secondary" href="{{ route('login') }}">Masuk sebagai Verifikator</a>
                @endauth
            </footer>
        </section>
    </div>
@endsection

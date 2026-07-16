@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Scan QR Verifikasi</h2>
            <p class="muted" style="margin: 6px 0 0;">Arahkan kamera ke QR pada bukti transaksi atau stock opname.</p>
        </div>
    </div>
    <div class="grid">
        <div class="card qr-scanner" data-qr-scanner>
            <div class="scanner-frame">
                <video data-qr-video autoplay muted playsinline></video>
                <div class="scanner-guide"></div>
            </div>
            <div>
                <label for="qr_camera">Kamera</label>
                <select id="qr_camera" data-qr-camera>
                    <option value="">Kamera default</option>
                </select>
            </div>
            <p class="muted" data-qr-status>Klik mulai scan untuk mengaktifkan kamera.</p>
            <div class="actions">
                <button class="button" type="button" data-qr-start data-keep-text="true">Mulai Scan</button>
                <button class="button secondary" type="button" data-qr-stop data-keep-text="true">Stop</button>
            </div>
        </div>
        <form action="{{ route('verify.scan.store') }}" method="post" data-qr-form>
            @csrf
            <label for="qr_payload">Hasil QR / Link Validasi</label>
            <textarea id="qr_payload" name="qr_payload" data-qr-input placeholder="Tempel link QR jika kamera perangkat tidak mendukung scan otomatis." required>{{ old('qr_payload') }}</textarea>
            <div class="actions" style="margin-top: 16px;">
                <button class="button" type="submit">Verifikasi</button>
                <a class="button secondary" href="{{ route('movements.index', ['verified' => 'no']) }}">Daftar Belum Verifikasi</a>
            </div>
        </form>
    </div>
@endsection

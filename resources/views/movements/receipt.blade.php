@extends('layouts.app')

@section('content')
    <style media="print">@page { size: 80mm auto; margin: 0; }</style>

    <div class="page-head no-print">
        <div>
            <h2>Bukti Transaksi</h2>
            <p class="muted receipt-subtitle">Bukti lengkap untuk pemeriksaan dan verifikasi barang.</p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('movements.index') }}">Kembali</a>
            <a class="button secondary" href="{{ $verificationUrl }}"><x-button-icon icon="scan" />Validasi QR</a>
            <button class="button" type="button" onclick="window.print()"><x-button-icon icon="print" />Cetak Tiket</button>
        </div>
    </div>

    <article class="receipt-detail no-print">
        <header class="receipt-detail-head">
            <div>
                <span class="receipt-eyebrow">SIMBADA-SKP · TRANSAKSI {{ strtoupper($movement->type === 'in' ? 'MASUK' : 'KELUAR') }}</span>
                <h3>{{ $movement->item?->name ?? '-' }}</h3>
                <p>{{ $movement->item?->code ?? '-' }}</p>
            </div>
            <div class="receipt-number">
                <span>No. Transaksi</span>
                <strong>#{{ $movement->transactionNumber() }}</strong>
            </div>
        </header>

        <div class="receipt-statuses">
            <span class="badge {{ $movement->type }}">{{ $movement->type === 'in' ? 'Barang Masuk' : 'Barang Keluar' }}</span>
            <span class="badge {{ $movement->status }}"><x-status-text :status="$movement->status" /></span>
            <span class="badge {{ $movement->isVerified() ? 'ok' : 'pending' }}">{{ $movement->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>
        </div>

        <section class="receipt-detail-grid">
            <div>
                <span>Waktu Transaksi</span>
                <strong>{{ $movement->movement_date->format('d M Y') }} {{ $movement->created_at->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</strong>
            </div>
            <div><span>Referensi</span><strong>{{ $movement->reference ?? '-' }}</strong></div>
            <div><span>Kategori</span><strong>{{ $movement->item?->category?->name ?? '-' }}</strong></div>
            <div><span>Lokasi/Unit Kerja</span><strong>{{ $movement->location?->name ?? $movement->item?->location?->name ?? '-' }}</strong></div>
            <div><span>Jumlah Input</span><strong>{{ $movement->input_quantity ?? $movement->quantity }} {{ $movement->input_unit ?? $movement->item?->unit }}</strong></div>
            <div>
                <span>Jumlah Stok</span>
                <strong>{{ $movement->quantity }} {{ $movement->item?->unit }}</strong>
                @if (($movement->unit_conversion ?? 1) > 1)
                    <small class="table-cell-meta">Konversi: {{ $movement->input_quantity }} {{ $movement->input_unit }} × {{ $movement->unit_conversion }}</small>
                @endif
            </div>
            <div><span>Perubahan Stok Lokasi</span><strong>{{ $movement->stock_before }} → {{ $movement->stock_after }}</strong></div>
            <div><span>Petugas</span><strong>{{ $movement->user?->name ?? '-' }}</strong></div>
            <div><span>Approver</span><strong>{{ $movement->approver?->name ?? '-' }}</strong></div>
            <div><span>Verifikator</span><strong>{{ $movement->verifier?->name ?? '-' }}</strong></div>
            @if (filled($movement->notes))
                <div class="receipt-detail-wide"><span>Catatan</span><strong>{{ $movement->notes }}</strong></div>
            @endif
        </section>

        @if (auth()->user()->isAdmin() && $movement->isPending())
            <section class="receipt-review no-print" aria-labelledby="transaction-review-title">
                <div>
                    <h4 id="transaction-review-title">Keputusan Persetujuan</h4>
                    <p>Pastikan seluruh detail transaksi di atas sudah sesuai sebelum memutuskan.</p>
                </div>
                <form action="{{ route('movements.approve', $movement) }}" method="post" data-confirm="Setujui transaksi ini? Stok akan diperbarui.">
                    @csrf
                    <button class="button" type="submit">Setujui Transaksi</button>
                </form>
                <form action="{{ route('movements.reject', $movement) }}" method="post" class="receipt-reject-form" data-confirm="Tolak transaksi ini? Keputusan tidak dapat diubah kembali." data-confirm-danger>
                    @csrf
                    <label for="rejection-reason">Alasan Penolakan</label>
                    <textarea id="rejection-reason" name="rejection_reason" rows="2" maxlength="500" required placeholder="Jelaskan alasan transaksi ditolak...">{{ old('rejection_reason') }}</textarea>
                    <button class="button danger" type="submit">Tolak Transaksi</button>
                </form>
            </section>
        @endif

        <aside class="receipt-verification">
            <div>{!! $qrSvg !!}</div>
            <div><strong>QR Verifikasi</strong><p>Perlihatkan bukti ini kepada verifikator atau pindai QR untuk memeriksa keaslian dan status transaksi.</p></div>
        </aside>
    </article>

    <article class="boarding-pass print-only">
        <header class="boarding-head">
            <div><strong>SIMBADA-SKP</strong><span>STOCK MOVEMENT PASS</span></div>
            <b>{{ $movement->type === 'in' ? 'IN' : 'OUT' }}</b>
        </header>
        <div class="boarding-officer">
            <small>PETUGAS TRANSAKSI</small>
            <strong>{{ $movement->user?->name ?? '-' }}</strong>
            <span>{{ $movement->type === 'in' ? 'Penerimaan barang' : 'Pengeluaran barang' }}</span>
        </div>
        <div class="boarding-info">
            <div><small>NO. TRANSAKSI</small><strong>#{{ $movement->transactionNumber() }}</strong></div>
            <div><small>WAKTU TRANSAKSI</small><strong>{{ $movement->movement_date->format('d/m/Y') }} {{ $movement->created_at->timezone('Asia/Jakarta')->format('H:i:s') }}</strong></div>
            <div><small>STATUS</small><strong>{{ strtoupper(match ($movement->status) { 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'pending' => 'Menunggu', default => $movement->status }) }}</strong></div>
            <div><small>VALIDASI</small><strong>{{ $movement->isVerified() ? 'VALID' : 'BELUM' }}</strong></div>
        </div>
        <section class="boarding-item">
            <small>BARANG</small><strong>{{ $movement->item?->name ?? '-' }}</strong>
            <span>KODE BARANG · {{ $movement->item?->code ?? '-' }}</span>
            <dl>
                <div><dt>Jumlah</dt><dd>{{ $movement->input_quantity ?? $movement->quantity }} {{ $movement->input_unit ?? $movement->item?->unit }}</dd></div>
                <div><dt>Lokasi</dt><dd>{{ $movement->location?->name ?? $movement->item?->location?->name ?? '-' }}</dd></div>
                <div><dt>Stok</dt><dd>{{ $movement->stock_before }} → {{ $movement->stock_after }}</dd></div>
                <div><dt>Referensi</dt><dd>{{ $movement->reference ?? '-' }}</dd></div>
            </dl>
        </section>
        <section class="boarding-gate">
            <div class="boarding-qr">{!! $qrSvg !!}</div>
            <div><small>PINDAI UNTUK PERIKSA</small><strong>VALIDASI BARANG</strong><span>Tunjukkan tiket ini kepada verifikator</span></div>
        </section>
        <footer>SIMBADA-SKP &middot; Dicetak {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</footer>
    </article>
@endsection

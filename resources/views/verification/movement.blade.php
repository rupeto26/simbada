@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Validasi Transaksi</h2>
            <p class="muted" style="margin: 6px 0 0;">Hasil scan QR bukti transaksi.</p>
        </div>
        <a class="button secondary" href="{{ route('movements.receipt', $movement) }}">Lihat Bukti</a>
    </div>
    <div class="card">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <p class="muted">Status Verifikasi</p>
                <h3><span class="badge {{ $movement->isVerified() ? 'ok' : 'pending' }}">{{ $movement->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span></h3>
            </div>
            @if (! $movement->isVerified())
                <form action="{{ route('verify.movement.store', $movement) }}" method="post" class="logout-form">
                    @csrf
                    <button class="button" type="submit">Verifikasi Sekarang</button>
                </form>
            @endif
        </div>
        <div class="grid" style="margin-top: 16px;">
            <div><p class="muted">Tanggal</p><strong>{{ $movement->movement_date->format('d M Y') }}</strong></div>
            <div><p class="muted">Tipe</p><strong>{{ $movement->type === 'in' ? 'Barang Masuk' : 'Barang Keluar' }}</strong></div>
            <div><p class="muted">Status Approval</p><strong>{{ ucfirst($movement->status) }}</strong></div>
            <div><p class="muted">User</p><strong>{{ $movement->user?->name ?? '-' }}</strong></div>
        </div>
        <h2>Barang</h2>
        <table>
            <tbody>
                <tr><th>Kode</th><td>{{ $movement->item?->code }}</td></tr>
                <tr><th>Nama</th><td>{{ $movement->item?->name }}</td></tr>
                <tr><th>Jumlah</th><td>{{ $movement->quantity }} {{ $movement->item?->unit }}</td></tr>
                <tr><th>Lokasi</th><td>{{ $movement->item?->location?->name ?? '-' }}</td></tr>
                <tr><th>Diverifikasi Oleh</th><td>{{ $movement->verifier?->name ?? '-' }} @if($movement->verified_at) ({{ $movement->verified_at->format('d M Y H:i') }}) @endif</td></tr>
            </tbody>
        </table>
    </div>
@endsection

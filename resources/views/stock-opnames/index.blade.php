@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div><h2>Stok Opname</h2><p class="muted page-subtitle">Riwayat pencocokan stok sistem dengan jumlah barang aktual.</p></div>
        <a class="button" href="{{ route('stock-opnames.create') }}">Catat Opname</a>
    </div>
    <div class="table-wrap">
        <table class="action-table stock-opname-table">
            <thead><tr><th>Tanggal</th><th>Barang</th><th>Lokasi</th><th>Stok Sistem</th><th>Stok Aktual</th><th>Selisih</th><th>Verifikasi</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($opnames as $opname)
                    <tr>
                        <td>{{ $opname->opname_date->format('d M Y') }}</td>
                        <td>{{ $opname->item?->name }}</td>
                        <td>{{ $opname->location?->name ?? $opname->item?->location?->name ?? '-' }}</td>
                        <td>{{ $opname->system_stock }} {{ $opname->item?->unit }}</td>
                        <td>{{ $opname->actual_stock }} {{ $opname->item?->unit }}</td>
                        <td><span class="badge {{ (int) $opname->difference === 0 ? 'ok' : ($opname->difference < 0 ? 'rejected' : 'pending') }}">{{ $opname->difference > 0 ? '+' : '' }}{{ $opname->difference }} {{ $opname->item?->unit }}</span></td>
                        <td><span class="badge {{ $opname->isVerified() ? 'ok' : 'pending' }}">{{ $opname->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span></td>
                        <td class="actions"><x-icon-action :href="route('stock-opnames.receipt', $opname)" label="Lihat bukti opname" icon="receipt" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><strong>Belum ada opname</strong><p>Catatan stok opname akan tampil di sini.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $opnames->links() }}
@endsection

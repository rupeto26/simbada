@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>Stock Opname</h2>
        <a class="button" href="{{ route('stock-opnames.create') }}">Catat Opname</a>
    </div>
    <div class="table-wrap">
        <table class="action-table">
            <thead><tr><th>Tanggal</th><th>Barang</th><th>Lokasi</th><th>Stok Sistem</th><th>Stok Aktual</th><th>Selisih</th><th>Verifikasi</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($opnames as $opname)
                    <tr>
                        <td>{{ $opname->opname_date->format('d M Y') }}</td>
                        <td>{{ $opname->item?->name }}</td>
                        <td>{{ $opname->location?->name ?? $opname->item?->location?->name ?? '-' }}</td>
                        <td>{{ $opname->system_stock }}</td>
                        <td>{{ $opname->actual_stock }}</td>
                        <td>{{ $opname->difference }}</td>
                        <td><span class="badge {{ $opname->isVerified() ? 'ok' : 'pending' }}">{{ $opname->isVerified() ? 'Terverifikasi' : 'Belum' }}</span></td>
                        <td class="actions"><x-icon-action :href="route('stock-opnames.receipt', $opname)" label="Lihat bukti opname" icon="receipt" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><strong>Belum ada opname</strong><p>Catatan stock opname akan tampil di sini.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $opnames->links() }}
@endsection

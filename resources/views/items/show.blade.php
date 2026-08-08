@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>{{ $item->name }}</h2>
        @if (auth()->user()->canManageItems())
            <div class="actions no-print">
                <a class="button secondary" href="{{ route('items.label', $item) }}">Cetak Label</a>
                <x-icon-action :href="route('items.edit', $item)" label="Edit barang" icon="edit" variant="edit" />
            </div>
        @endif
    </div>
    @if ($item->image_url)
        <div class="item-detail-image-wrap">
            <img class="item-detail-image" src="{{ $item->image_url }}" alt="Foto {{ $item->name }}">
        </div>
    @endif
    <div class="grid">
        <div class="card"><p class="muted">Kode</p><h3>{{ $item->code }}</h3></div>
        <div class="card"><p class="muted">Total Stok Semua Lokasi</p><h3>{{ $item->stock }} {{ $item->unit }}</h3></div>
        <div class="card"><p class="muted">Konversi Pembelian</p><h3>{{ $item->purchase_unit ?? $item->unit }} = {{ $item->purchase_unit_conversion ?? 1 }} {{ $item->unit }}</h3></div>
        <div class="card"><p class="muted">Kategori</p><h3>{{ $item->category?->name ?? '-' }}</h3></div>
        <div class="card"><p class="muted">Lokasi</p><h3>{{ $item->location?->name ?? '-' }}</h3></div>
        <div class="card"><p class="muted">Status</p><h3><span class="badge {{ $item->is_low_stock ? 'low' : 'ok' }}">{{ $item->is_low_stock ? 'Stok rendah' : 'Aman' }}</span></h3></div>
        <div class="card"><p class="muted">Flag</p><h3>
            @if ($item->is_priority)<span class="badge pending">Prioritas</span>@endif
            @if ($item->is_special_order)<span class="badge role">Pesanan khusus</span>@endif
            @unless ($item->is_priority || $item->is_special_order)<span class="muted">-</span>@endunless
        </h3></div>
    </div>
    <div class="card" style="margin-top: 16px;">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <p class="muted">Label Akses Barang</p>
                <strong>{{ $detailUrl }}</strong>
            </div>
            <div aria-label="QR Code barang">
                {!! $qrSvg !!}
            </div>
        </div>
    </div>
    <h2>Stok Per Lokasi</h2>
    <div class="table-wrap">
        <table class="action-table item-location-table">
            <thead><tr><th>Lokasi/Unit Kerja</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($item->locationStocks as $locationStock)
                    <tr>
                        <td>{{ $locationStock->location?->name ?? '-' }}</td>
                        <td>{{ $locationStock->stock }} {{ $item->unit }}</td>
                        <td><span class="badge {{ $locationStock->stock <= $item->minimum_stock ? 'low' : 'ok' }}">{{ $locationStock->stock <= $item->minimum_stock ? 'Stok rendah' : 'Aman' }}</span></td>
                        <td class="actions">
                            <x-icon-action :href="route('movements.create', ['item_id' => $item->id, 'location_id' => $locationStock->location_id, 'type' => 'in'])" label="Barang masuk" icon="incoming" variant="incoming" />
                            <x-icon-action :href="route('movements.create', ['item_id' => $item->id, 'location_id' => $locationStock->location_id, 'type' => 'out'])" label="Barang keluar" icon="outgoing" variant="outgoing" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">Belum ada stok lokasi untuk barang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p>{{ $item->description }}</p>
    <h2>Riwayat Keluar Masuk</h2>
    <div class="table-wrap">
        <table class="readable-table item-history-table">
            <thead><tr><th>Tanggal</th><th>Lokasi</th><th>Tipe</th><th>Status</th><th>Jumlah</th><th>Sebelum</th><th>Sesudah</th><th>User</th><th>Referensi</th></tr></thead>
            <tbody>
                @forelse ($item->stockMovements as $movement)
                    <tr><td>{{ $movement->movement_date->format('d M Y') }}</td><td>{{ $movement->location?->name ?? '-' }}</td><td><span class="badge {{ $movement->type }}">{{ $movement->type === 'in' ? 'Masuk' : 'Keluar' }}</span></td><td><span class="badge {{ $movement->status }}"><x-status-text :status="$movement->status" /></span></td><td>{{ $movement->quantity }}</td><td>{{ $movement->stock_before }}</td><td>{{ $movement->stock_after }}</td><td>{{ $movement->user?->name ?? '-' }}</td><td>{{ $movement->reference }}</td></tr>
                @empty
                    <tr><td colspan="9" class="muted">Belum ada transaksi untuk barang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

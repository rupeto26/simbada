@extends('layouts.app')

@section('content')
    <div class="page-head item-detail-head">
        <div>
            <p class="eyebrow">Detail Stok Barang</p>
            <h2>{{ $item->name }}</h2>
            <p class="muted item-detail-code">{{ $item->code }}</p>
        </div>
        @if (auth()->user()->canManageItems())
            <div class="actions no-print">
                <a class="button secondary" href="{{ route('items.label', $item) }}"><x-button-icon icon="print" />Cetak Label</a>
                <x-icon-action :href="route('items.edit', $item)" label="Edit barang" icon="edit" variant="edit" />
            </div>
        @endif
    </div>
    @if ($item->image_url)
        <div class="item-detail-image-wrap">
            <img class="item-detail-image" src="{{ $item->image_url }}" alt="Foto {{ $item->name }}">
        </div>
    @endif
    <div class="item-detail-summary">
        <div class="card item-summary-card item-summary-stock">
            <p class="muted">Total Stok</p>
            <strong>{{ $item->stock }} <span>{{ $item->unit }}</span></strong>
            <small>Akumulasi seluruh lokasi</small>
        </div>
        <div class="card item-summary-card">
            <p class="muted">Kategori</p>
            <strong>{{ $item->category?->name ?? 'Belum ditentukan' }}</strong>
        </div>
        <div class="card item-summary-card">
            <p class="muted">Lokasi Utama</p>
            <strong>{{ $item->location?->name ?? 'Belum ditentukan' }}</strong>
        </div>
        <div class="card item-summary-card">
            <p class="muted">Konversi Pembelian</p>
            <strong>{{ $item->purchase_unit ?? $item->unit }} = {{ $item->purchase_unit_conversion ?? 1 }} {{ $item->unit }}</strong>
        </div>
        <div class="card item-summary-card">
            <p class="muted">Kondisi Stok</p>
            <div class="item-summary-badges">
                <span class="badge {{ $item->is_low_stock ? 'low' : 'ok' }}">{{ $item->is_low_stock ? 'Stok rendah' : 'Aman' }}</span>
                @if ($item->is_priority)<span class="badge pending">Prioritas</span>@endif
                @if ($item->is_special_order)<span class="badge role">Pesanan khusus</span>@endif
            </div>
        </div>
    </div>
    <div class="card item-access-card">
        <div class="item-access-copy">
            <p class="eyebrow">Label Akses Barang</p>
            <h3>Pindai untuk membuka detail stok</h3>
            <p class="muted">Gunakan QR ini pada label rak atau barang agar detail stok dapat ditemukan lebih cepat.</p>
            <a href="{{ $detailUrl }}">{{ $detailUrl }}</a>
        </div>
        <div class="item-access-qr" aria-label="QR Code barang">
                {!! $qrSvg !!}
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
                            @if (auth()->user()->canReceiveStock())
                                <x-icon-action :href="route('movements.create', ['item_id' => $item->id, 'location_id' => $locationStock->location_id, 'type' => 'in'])" label="Barang masuk" icon="incoming" variant="incoming" />
                            @endif
                            @if (auth()->user()->canUseStock() && $locationStock->stock > 0)
                                <x-icon-action :href="route('movements.create', ['item_id' => $item->id, 'location_id' => $locationStock->location_id, 'type' => 'out'])" label="Barang keluar" icon="outgoing" variant="outgoing" />
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty-state compact"><strong>Belum ada stok lokasi</strong><p>Stok per lokasi akan tampil setelah transaksi dicatat.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($item->description)
        <section class="card item-description-card">
            <p class="eyebrow">Deskripsi Barang</p>
            <p>{{ $item->description }}</p>
        </section>
    @endif
    <h2>{{ auth()->user()->isPengguna() ? 'Riwayat Transaksi Saya' : 'Riwayat Keluar Masuk' }}</h2>
    <div class="table-wrap">
        <table class="readable-table item-history-table">
            <thead><tr><th>Tanggal</th><th>Lokasi</th><th>Tipe</th><th>Status</th><th>Jumlah</th><th>Sebelum</th><th>Sesudah</th><th>Pengguna</th><th>Referensi</th></tr></thead>
            <tbody>
                @forelse ($item->stockMovements as $movement)
                    <tr>
                        <td>{{ $movement->movement_date->format('d M Y') }}</td>
                        <td>{{ $movement->location?->name ?? '-' }}</td>
                        <td><span class="badge {{ $movement->type }}">{{ $movement->type === 'in' ? 'Masuk' : 'Keluar' }}</span></td>
                        <td>
                            @if ($movement->isCorrection())
                                <span class="badge corrected">Koreksi</span>
                            @elseif ($movement->correctionMovement)
                                <span class="badge corrected">Dikoreksi</span>
                            @else
                                <span class="badge {{ $movement->status }}"><x-status-text :status="$movement->status" /></span>
                            @endif
                        </td>
                        <td>{{ $movement->quantity }} {{ $item->unit }}</td>
                        <td>{{ $movement->stock_before }} {{ $item->unit }}</td>
                        <td>{{ $movement->stock_after }} {{ $item->unit }}</td>
                        <td>{{ $movement->user?->name ?? '-' }}</td>
                        <td>{{ $movement->reference ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty-state compact"><strong>Belum ada transaksi</strong><p>Riwayat barang masuk dan keluar akan tampil di sini.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

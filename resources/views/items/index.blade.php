@extends('layouts.app')

@section('content')
    @php($isStockView = request()->routeIs('stock.*'))
    <div class="page-head">
        <div>
            <h2>{{ $isStockView ? 'Stok Barang' : 'Master Barang' }}</h2>
            <p class="muted" style="margin: 6px 0 0;">{{ $isStockView ? 'Pantau ketersediaan stok dan akses transaksi barang.' : 'Kelola identitas barang, kategori, lokasi, status aktif, dan aturan approval.' }}</p>
        </div>
        @if (auth()->user()->canManageItems() && ! $isStockView)
            <div class="actions">
                <a class="button secondary" href="{{ route('items.import.create') }}">Import CSV</a>
                <a class="button" href="{{ route('items.create') }}">Tambah Barang</a>
            </div>
        @endif
    </div>
    <form method="get" class="filter-form">
        <details class="filter-panel" open>
            <summary>Filter Barang</summary>
            <div class="filter-panel-body">
                <div class="row">
                    <div>
                        <label for="search">Cari Barang</label>
                        <input id="search" name="search" value="{{ request('search') }}" placeholder="Kode atau nama barang">
                    </div>
                    <div>
                        <label for="category_id">Kategori</label>
                        <select id="category_id" name="category_id">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="location_id">Lokasi</label>
                        <select id="location_id" name="location_id">
                            <option value="">Semua lokasi</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected(request('location_id') == $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">Semua status</option>
                            <option value="low" @selected(request('status') === 'low')>Stok rendah</option>
                            @unless ($isStockView)
                                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                            @endunless
                        </select>
                    </div>
                    <div>
                        <label for="flag">Flag</label>
                        <select id="flag" name="flag">
                            <option value="">Semua flag</option>
                            <option value="priority" @selected(request('flag') === 'priority')>Prioritas</option>
                            <option value="special" @selected(request('flag') === 'special')>Pesanan khusus</option>
                        </select>
                    </div>
                </div>
                <div class="actions" style="margin-top: 14px;">
                    <button class="button" type="submit">Terapkan Filter</button>
                    <a class="button secondary" href="{{ auth()->user()->canManageItems() ? route('items.index') : route('stock.index') }}">Reset</a>
                </div>
            </div>
        </details>
    </form>
    <div class="table-wrap">
        <table>
            @if ($isStockView)
                <thead><tr><th>Kode</th><th>Barang</th><th>Stok</th><th>Minimum</th><th>Status Stok</th><th>Aksi Cepat</th></tr></thead>
            @else
                <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Lokasi</th><th>Stok</th><th>Konversi</th><th>Minimum</th><th>Approval</th><th>Flag</th><th>Status</th><th>Aksi</th></tr></thead>
            @endif
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        @if ($isStockView)
                            <td>{{ $item->code }}</td>
                            <td>
                                <a href="{{ route('stock.show', $item) }}">{{ $item->name }}</a>
                                <div class="muted">{{ $item->category?->name ?? '-' }} - {{ $item->location?->name ?? '-' }}</div>
                            </td>
                            <td><strong>{{ $item->stock }} {{ $item->unit }}</strong></td>
                            <td>{{ $item->minimum_stock }} {{ $item->unit }}</td>
                            <td><span class="badge {{ $item->is_low_stock ? 'low' : 'ok' }}">{{ $item->is_low_stock ? 'Stok rendah' : 'Aman' }}</span></td>
                            <td class="actions">
                                <a class="button secondary" href="{{ route('stock.show', $item) }}">Detail</a>
                                @if (auth()->user()->canReceiveStock())
                                    <a class="button secondary" href="{{ route('movements.create', ['item_id' => $item->id, 'type' => 'in']) }}">Barang Masuk</a>
                                @endif
                                @if (auth()->user()->canUseStock())
                                    <a class="button secondary" href="{{ route('movements.create', ['item_id' => $item->id, 'type' => 'out']) }}">Barang Keluar</a>
                                @endif
                            </td>
                        @else
                            <td>{{ $item->code }}</td>
                            <td><a href="{{ route('items.show', $item) }}">{{ $item->name }}</a></td>
                            <td>{{ $item->category?->name ?? '-' }}</td>
                            <td>{{ $item->location?->name ?? '-' }}</td>
                            <td>{{ $item->stock }} {{ $item->unit }}</td>
                            <td>{{ $item->purchase_unit ?? $item->unit }} = {{ $item->purchase_unit_conversion ?? 1 }} {{ $item->unit }}</td>
                            <td>{{ $item->minimum_stock }}</td>
                            <td>{{ $item->approval_threshold }} {{ $item->unit }}</td>
                            <td>
                                @if ($item->is_priority)<span class="badge pending">Prioritas</span>@endif
                                @if ($item->is_special_order)<span class="badge role">Pesanan khusus</span>@endif
                                @unless ($item->is_priority || $item->is_special_order)<span class="muted">-</span>@endunless
                            </td>
                            <td>
                                <span class="badge {{ $item->is_active ? 'ok' : 'rejected' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                <span class="badge {{ $item->is_low_stock ? 'low' : 'ok' }}">{{ $item->is_low_stock ? 'Stok rendah' : 'Aman' }}</span>
                            </td>
                            <td class="actions">
                                <a class="button secondary" href="{{ route('items.edit', $item) }}">Edit</a>
                                @if ($item->is_active)
                                    <form action="{{ route('items.destroy', $item) }}" method="post" class="logout-form" onsubmit="return confirm('Nonaktifkan barang ini? Histori transaksi tetap tersimpan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button danger" type="submit">Nonaktifkan</button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $isStockView ? 6 : 11 }}"><div class="empty-state"><svg viewBox="0 0 24 24" fill="none"><path d="m3 7 9-4 9 4-9 4-9-4Zm0 5 9 4 9-4M3 17l9 4 9-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><strong>Belum ada barang</strong><p>Tambahkan barang pertama untuk mulai mengelola stok.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
@endsection

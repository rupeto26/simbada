@extends('layouts.app')

@section('content')
    <div class="page-head catalog-head">
        <div>
            <h2>Katalog Barang</h2>
            <p class="muted" style="margin: 6px 0 0;">Kenali dan temukan barang melalui foto, kategori, atau nama.</p>
        </div>
    </div>

    <form method="get" class="catalog-filter">
        <div>
            <label for="catalog-search">Cari Barang</label>
            <input id="catalog-search" name="search" value="{{ request('search') }}" placeholder="Cari nama, kode, atau keterangan..." autofocus>
        </div>
        <div>
            <label for="catalog-category">Kategori</label>
            <select id="catalog-category" name="category_id">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="catalog-per-page">Per Halaman</label>
            <select id="catalog-per-page" name="per_page" onchange="this.form.requestSubmit()">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} barang</option>
                @endforeach
            </select>
        </div>
        <div class="actions">
            <button class="button" type="submit">Cari</button>
            <a class="button secondary" href="{{ route('catalog.index') }}">Reset</a>
        </div>
    </form>

    <div class="catalog-result-head">
        <strong>{{ $items->total() }} barang ditemukan</strong>
        <span class="muted">Klik foto atau nama untuk melihat detail stok.</span>
    </div>

    <div class="catalog-grid">
        @forelse ($items as $item)
            <article class="catalog-card">
                <a class="catalog-image" href="{{ route('stock.show', $item) }}" aria-label="Lihat detail {{ $item->name }}">
                    @if ($item->image_url)
                        <img src="{{ $item->image_url }}" alt="Foto {{ $item->name }}" loading="lazy">
                    @else
                        <span class="catalog-placeholder" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="m4 7 8-4 8 4v10l-8 4-8-4V7Zm0 0 8 4m8-4-8 4m0 10V11" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            <small>Foto belum tersedia</small>
                        </span>
                    @endif
                    @if ($item->is_low_stock)
                        <span class="catalog-stock-badge low">Stok rendah</span>
                    @endif
                </a>
                <div class="catalog-body">
                    <span class="catalog-category">{{ $item->category?->name ?? 'Tanpa kategori' }}</span>
                    <a class="catalog-name" href="{{ route('stock.show', $item) }}">{{ $item->name }}</a>
                    <span class="catalog-code">{{ $item->code }}</span>
                    @if ($item->description)
                        <p>{{ $item->description }}</p>
                    @endif
                    <div class="catalog-meta">
                        <span>Stok tersedia</span>
                        <strong>{{ $item->stock }} {{ $item->unit }}</strong>
                    </div>
                    <div class="catalog-actions">
                        <x-icon-action :href="route('stock.show', $item)" label="Detail barang" icon="detail" />
                        @if (auth()->user()->canReceiveStock())
                            <x-icon-action :href="route('movements.create', ['item_id' => $item->id, 'type' => 'in'])" label="Barang masuk" icon="incoming" variant="incoming" />
                        @endif
                        @if (auth()->user()->canUseStock() && $item->stock > 0)
                            <x-icon-action :href="route('movements.create', ['item_id' => $item->id, 'type' => 'out'])" label="Barang keluar" icon="outgoing" variant="outgoing" />
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="empty-state catalog-empty">
                <svg viewBox="0 0 24 24" fill="none"><path d="m3 7 9-4 9 4-9 4-9-4Zm0 5 9 4 9-4M3 17l9 4 9-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <strong>Barang tidak ditemukan</strong>
                <p>Coba gunakan kata kunci atau kategori lain.</p>
            </div>
        @endforelse
    </div>

    {{ $items->links() }}
@endsection

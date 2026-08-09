@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div><h2>Kategori Barang</h2><p class="muted page-subtitle">Kelola kelompok dan struktur kode barang.</p></div>
        <div class="actions">
            <a class="button secondary" href="{{ route('data-exchange.index', ['focus' => 'categories']) }}">Impor & Ekspor</a>
            <a class="button" href="{{ route('categories.create') }}">Tambah Kategori</a>
        </div>
    </div>
    <form method="get" class="filter-form">
        <details class="filter-panel" open>
            <summary>Filter Kategori</summary>
            <div class="filter-panel-body">
                <div class="row">
                    <div>
                        <label for="search">Cari Kategori</label>
                        <input id="search" name="search" value="{{ request('search') }}" placeholder="Kode, nama, atau deskripsi">
                    </div>
                    <div>
                        <label for="parent_id">Kategori Induk</label>
                        <select id="parent_id" name="parent_id">
                            <option value="">Semua induk</option>
                            @foreach ($parentCategories as $parentCategory)
                                <option value="{{ $parentCategory->id }}" @selected(request('parent_id') == $parentCategory->id)>{{ $parentCategory->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="filter-visibility">
                    <label for="visibility">Status Data</label>
                    <select id="visibility" name="visibility">
                        <option value="active" @selected(request('visibility', 'active') === 'active')>Aktif</option>
                        <option value="inactive" @selected(request('visibility') === 'inactive')>Nonaktif</option>
                        <option value="all" @selected(request('visibility') === 'all')>Semua</option>
                    </select>
                </div>
                <div class="actions" style="margin-top: 14px;">
                    <button class="button" type="submit">Terapkan Filter</button>
                    <a class="button secondary" href="{{ route('categories.index') }}">Reset</a>
                </div>
            </div>
        </details>
    </form>
    <div class="table-wrap">
        <table class="action-table categories-table">
            <thead><tr><th>Kode</th><th>Nama</th><th>Induk</th><th>Deskripsi</th><th>Jumlah Barang</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->code ?? '-' }}</td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->parent?->display_name ?? '-' }}</td>
                        <td>{{ $category->description ?? '-' }}</td>
                        <td>{{ $category->items_count }}</td>
                        <td><span class="badge {{ $category->is_active ? 'ok' : 'rejected' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="actions">
                            <x-icon-action :href="route('categories.edit', $category)" label="Edit kategori" icon="edit" variant="edit" />
                            @if ($category->is_active)
                                <form action="{{ route('categories.destroy', $category) }}" method="post" class="logout-form" data-confirm="Nonaktifkan kategori ini? Barang lama tetap menyimpan kategori tersebut." data-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-action label="Nonaktifkan kategori" icon="disable" variant="danger" type="submit" />
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><strong>Belum ada kategori</strong><p>Tambahkan kategori agar barang dapat dikelompokkan dengan konsisten.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $categories->links() }}
@endsection

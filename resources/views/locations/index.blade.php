@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div><h2>Lokasi</h2><p class="muted page-subtitle">Kelola lokasi penyimpanan dan unit kerja.</p></div>
        <div class="actions">
            <a class="button secondary" href="{{ route('data-exchange.index', ['focus' => 'locations']) }}">Impor & Ekspor</a>
            <a class="button" href="{{ route('locations.create') }}">Tambah Lokasi</a>
        </div>
    </div>
    <form method="get" class="filter-form">
        <details class="filter-panel" open>
            <summary>Filter Lokasi</summary>
            <div class="filter-panel-body">
                <div class="row">
                    <div>
                        <label for="search">Cari Lokasi</label>
                        <input id="search" name="search" value="{{ request('search') }}" placeholder="Nama atau deskripsi lokasi">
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
                    <a class="button secondary" href="{{ route('locations.index') }}">Reset</a>
                </div>
            </div>
        </details>
    </form>
    <div class="table-wrap">
        <table class="action-table locations-table">
            <thead><tr><th>Nama</th><th>Deskripsi</th><th>Jumlah Barang</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($locations as $location)
                    <tr>
                        <td>{{ $location->name }}</td>
                        <td>{{ $location->description ?? '-' }}</td>
                        <td>{{ $location->items_count }}</td>
                        <td><span class="badge {{ $location->is_active ? 'ok' : 'rejected' }}">{{ $location->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="actions">
                            <x-icon-action :href="route('locations.edit', $location)" label="Edit lokasi" icon="edit" variant="edit" />
                            @if ($location->is_active)
                                <form action="{{ route('locations.destroy', $location) }}" method="post" class="logout-form" data-confirm="Nonaktifkan lokasi ini? Barang lama tetap menyimpan lokasi tersebut." data-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-action label="Nonaktifkan lokasi" icon="disable" variant="danger" type="submit" />
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><strong>Belum ada lokasi</strong><p>Tambahkan lokasi agar stok dapat dicatat per tempat penyimpanan.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $locations->links() }}
@endsection

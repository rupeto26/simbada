@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Master Satuan</h2>
            <p class="muted page-subtitle">Standarkan satuan stok dan pembelian. Nilai konversi tetap diatur per barang.</p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('data-exchange.index', ['focus' => 'units']) }}">Impor & Ekspor</a>
            <a class="button" href="{{ route('units.create') }}">Tambah Satuan</a>
        </div>
    </div>

    <form method="get" class="filter-form">
        <details class="filter-panel" open>
            <summary>Filter Satuan</summary>
            <div class="filter-panel-body">
                <div class="row">
                    <div>
                        <label for="search">Cari Satuan</label>
                        <input id="search" name="search" value="{{ request('search') }}" placeholder="Nama atau singkatan">
                    </div>
                    <div class="filter-visibility">
                        <label for="visibility">Status Data</label>
                        <select id="visibility" name="visibility">
                            <option value="active" @selected(request('visibility', 'active') === 'active')>Aktif</option>
                            <option value="inactive" @selected(request('visibility') === 'inactive')>Nonaktif</option>
                            <option value="all" @selected(request('visibility') === 'all')>Semua</option>
                        </select>
                    </div>
                </div>
                <div class="actions form-actions">
                    <button class="button" type="submit">Terapkan Filter</button>
                    <a class="button secondary" href="{{ route('units.index') }}">Reset</a>
                </div>
            </div>
        </details>
    </form>

    <div class="table-wrap">
        <table class="action-table units-table">
            <thead>
                <tr><th>Nama</th><th>Singkatan</th><th>Digunakan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($units as $unit)
                    <tr>
                        <td>
                            <strong>{{ $unit->name }}</strong>
                            @if ($unit->description)
                                <span class="table-cell-meta">{{ $unit->description }}</span>
                            @endif
                        </td>
                        <td><code class="unit-symbol">{{ $unit->symbol }}</code></td>
                        <td>
                            <span>{{ $unit->stock_items_count }} stok</span>
                            <span class="table-cell-meta">{{ $unit->purchase_items_count }} pembelian</span>
                        </td>
                        <td><span class="badge {{ $unit->is_active ? 'ok' : 'rejected' }}">{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="actions">
                            <x-icon-action :href="route('units.edit', $unit)" label="Edit satuan" icon="edit" variant="edit" />
                            @if ($unit->is_active)
                                <form action="{{ route('units.destroy', $unit) }}" method="post" class="logout-form" data-confirm="Nonaktifkan satuan ini?" data-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-action label="Nonaktifkan satuan" icon="disable" variant="danger" type="submit" />
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><strong>Belum ada satuan</strong><p>Tambahkan satuan agar dapat dipilih pada barang dan pengajuan.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $units->links() }}
@endsection

@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>Catat Stock Opname</h2>
        <a class="button secondary" href="{{ route('stock-opnames.index') }}">Kembali</a>
    </div>
    <form action="{{ route('stock-opnames.store') }}" method="post">
        @csrf
        <div class="row">
            <div>
                <label for="item_id">Barang</label>
                <select id="item_id" name="item_id" required>
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>{{ $item->code }} - {{ $item->name }} (stok {{ $item->stock }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="location_id">Lokasi/Unit Kerja</label>
                <select id="location_id" name="location_id" required>
                    <option value="">Pilih lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="opname_date">Tanggal</label>
                <input id="opname_date" name="opname_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('opname_date', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="actual_stock">Stok Aktual</label>
                <input id="actual_stock" name="actual_stock" type="number" min="0" value="{{ old('actual_stock', 0) }}" required>
            </div>
        </div>
        <label style="display: flex; gap: 8px; align-items: center; font-weight: 600;">
            <input name="apply_adjustment" type="checkbox" value="1" style="width: auto;" @checked(old('apply_adjustment'))>
            Terapkan penyesuaian ke stok sistem
        </label>
        <label for="notes">Catatan</label>
        <textarea id="notes" name="notes">{{ old('notes') }}</textarea>
        <div class="actions" style="margin-top: 16px;">
            <button class="button" type="submit">Simpan Opname</button>
        </div>
    </form>
@endsection

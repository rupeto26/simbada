@extends('layouts.app')

@section('content')
    <h2>Catat Barang Masuk/Keluar</h2>
    @if (auth()->user()->isPengguna())
        <div class="alert success">Barang keluar akan mengikuti batas approval di master barang. Barang bernilai tinggi bisa wajib approval walaupun jumlahnya kecil.</div>
    @endif
    <form action="{{ route('movements.store') }}" method="post">
        @csrf
        <div class="row">
            <div>
                <label for="item_id">Barang</label>
                <select id="item_id" name="item_id" required>
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        @php
                            $stockLabel = $item->code.' - '.$item->name.' (stok '.$item->stock.' '.$item->unit.')';
                            $purchaseLabel = $item->code.' - '.$item->name.' (stok '.$item->stock.' '.$item->unit.', beli '.($item->purchase_unit ?? $item->unit).'='.($item->purchase_unit_conversion ?? 1).' '.$item->unit.')';
                        @endphp
                        <option
                            value="{{ $item->id }}"
                            data-out-label="{{ $stockLabel }}"
                            data-in-label="{{ $purchaseLabel }}"
                            @selected(old('item_id', request('item_id')) == $item->id)
                        >{{ $stockLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="location_id">Lokasi/Unit Kerja</label>
                <select id="location_id" name="location_id" required>
                    <option value="">Pilih lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected(old('location_id', request('location_id')) == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="type">Tipe Transaksi</label>
                <select id="type" name="type" required>
                    @if (in_array('in', $allowedTypes, true))
                        <option value="in" @selected(old('type', request('type')) === 'in')>Barang Masuk</option>
                    @endif
                    @if (in_array('out', $allowedTypes, true))
                        <option value="out" @selected(old('type', request('type')) === 'out')>Barang Keluar</option>
                    @endif
                </select>
            </div>
        </div>
        <div class="row">
            <div>
                <label for="quantity">Jumlah</label>
                <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', request('quantity', 1)) }}" required>
                <p class="muted" style="margin: 6px 0 0;">Barang masuk mengikuti satuan pembelian. Barang keluar mengikuti satuan pemakaian/stok.</p>
            </div>
            <div>
                <label for="movement_date">Tanggal</label>
                <input id="movement_date" name="movement_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('movement_date', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="reference">Referensi</label>
                <input id="reference" name="reference" value="{{ old('reference') }}" placeholder="PO, DO, atau nomor dokumen">
            </div>
        </div>
        <label for="notes">Catatan</label>
        <textarea id="notes" name="notes">{{ old('notes') }}</textarea>
        <div class="actions" style="margin-top: 16px;">
            <button class="button" type="submit">Simpan Transaksi</button>
            <a class="button secondary" href="{{ route('movements.index') }}">Batal</a>
        </div>
    </form>

    <script>
        (() => {
            const typeSelect = document.getElementById('type');
            const itemSelect = document.getElementById('item_id');

            function updateItemLabels() {
                const labelKey = typeSelect.value === 'in' ? 'inLabel' : 'outLabel';

                [...itemSelect.options].forEach((option) => {
                    if (option.dataset[labelKey]) {
                        option.textContent = option.dataset[labelKey];
                    }
                });
            }

            typeSelect.addEventListener('change', updateItemLabels);
            updateItemLabels();
        })();
    </script>
@endsection

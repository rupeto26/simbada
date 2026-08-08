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
                        <option
                            value="{{ $item->id }}"
                            data-unit="{{ $item->unit }}"
                            data-purchase-unit="{{ $item->purchase_unit ?? $item->unit }}"
                            data-conversion="{{ $item->purchase_unit_conversion ?? 1 }}"
                            data-stocks='@json($item->locationStocks->pluck('stock', 'location_id'))'
                            @selected(old('item_id', request('item_id')) == $item->id)
                        >{{ $item->code }} - {{ $item->name }}</option>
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
        <div id="stock-information" class="selection-information" hidden aria-live="polite">
            <span>Stok tersedia di lokasi</span>
            <strong id="available-stock">0</strong>
        </div>
        <div id="purchase-information" class="selection-information" hidden aria-live="polite">
            <span>Satuan barang masuk</span>
            <strong id="purchase-conversion"></strong>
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
            const locationSelect = document.getElementById('location_id');
            const stockInformation = document.getElementById('stock-information');
            const availableStock = document.getElementById('available-stock');
            const purchaseInformation = document.getElementById('purchase-information');
            const purchaseConversion = document.getElementById('purchase-conversion');
            const quantityInput = document.getElementById('quantity');

            function updateSelectionInformation() {
                const option = itemSelect.selectedOptions[0];
                const hasItem = Boolean(itemSelect.value);
                const isOut = typeSelect.value === 'out';

                stockInformation.hidden = !isOut || !hasItem || !locationSelect.value;
                purchaseInformation.hidden = isOut || !hasItem;

                if (!stockInformation.hidden) {
                    const stocks = JSON.parse(option.dataset.stocks || '{}');
                    const stock = Number(stocks[locationSelect.value] ?? 0);
                    availableStock.textContent = `${stock} ${option.dataset.unit}`;
                    quantityInput.max = stock;
                } else {
                    quantityInput.removeAttribute('max');
                }

                if (!purchaseInformation.hidden) {
                    const conversion = Number(option.dataset.conversion || 1);
                    purchaseConversion.textContent = conversion > 1
                        ? `1 ${option.dataset.purchaseUnit} = ${conversion} ${option.dataset.unit}`
                        : option.dataset.purchaseUnit;
                }
            }

            typeSelect.addEventListener('change', updateSelectionInformation);
            itemSelect.addEventListener('change', updateSelectionInformation);
            locationSelect.addEventListener('change', updateSelectionInformation);
            updateSelectionInformation();
        })();
    </script>
@endsection

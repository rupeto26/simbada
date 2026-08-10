@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div><h2>Catat Stok Opname</h2><p class="muted page-subtitle">Bandingkan stok sistem dengan jumlah barang aktual pada lokasi tertentu.</p></div>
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
                        <option value="{{ $item->id }}" data-unit="{{ $item->unit }}" data-stocks='@json($item->locationStocks->pluck('stock', 'location_id'))' @selected(old('item_id') == $item->id)>{{ $item->code }} - {{ $item->name }}</option>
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
                <input
                    id="opname_date"
                    name="opname_date"
                    type="date"
                    max="{{ now()->toDateString() }}"
                    value="{{ auth()->user()->isAdmin() ? old('opname_date', now()->toDateString()) : now()->toDateString() }}"
                    @readonly(! auth()->user()->isAdmin())
                    required
                >
                @unless (auth()->user()->isAdmin())
                    <p class="muted" style="margin: 6px 0 0;">Tanggal otomatis mengikuti tanggal pencatatan hari ini.</p>
                @endunless
            </div>
            <div>
                <label for="actual_stock">Stok Aktual</label>
                <input id="actual_stock" name="actual_stock" type="number" min="0" value="{{ old('actual_stock', 0) }}" required>
            </div>
        </div>
        <div id="stock-information" class="selection-information" hidden aria-live="polite">
            <span>Stok sistem di lokasi</span>
            <strong id="system-stock">0</strong>
        </div>
        <label class="checkbox-row">
            <input name="apply_adjustment" type="checkbox" value="1" @checked(old('apply_adjustment'))>
            Terapkan penyesuaian ke stok sistem
        </label>
        <label for="notes">Catatan</label>
        <textarea id="notes" name="notes">{{ old('notes') }}</textarea>
        <div class="actions form-actions">
            <button class="button" type="submit">Simpan Opname</button>
        </div>
    </form>

    <script>
        (() => {
            const itemSelect = document.getElementById('item_id');
            const locationSelect = document.getElementById('location_id');
            const information = document.getElementById('stock-information');
            const systemStock = document.getElementById('system-stock');

            function updateSystemStock() {
                const option = itemSelect.selectedOptions[0];
                information.hidden = !itemSelect.value || !locationSelect.value;

                if (!information.hidden) {
                    const stocks = JSON.parse(option.dataset.stocks || '{}');
                    systemStock.textContent = `${stocks[locationSelect.value] ?? 0} ${option.dataset.unit}`;
                }
            }

            itemSelect.addEventListener('change', updateSystemStock);
            locationSelect.addEventListener('change', updateSystemStock);
            updateSystemStock();
        })();
    </script>
@endsection

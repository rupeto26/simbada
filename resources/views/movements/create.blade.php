@extends('layouts.app')

@section('content')
    @php
        $selectedItemId = old('item_id', request('item_id'));
        $selectedLocationId = old('location_id', request('location_id'));
    @endphp
    <div class="page-head">
        <div><h2>Catat Barang Masuk/Keluar</h2><p class="muted page-subtitle">Pilih barang dan lokasi untuk mencatat perubahan stok.</p></div>
        <a class="button secondary" href="{{ route('movements.index') }}">Kembali</a>
    </div>
    @if (auth()->user()->isPengguna())
        <div class="alert success">Barang keluar mengikuti batas persetujuan di master barang. Barang bernilai tinggi dapat memerlukan persetujuan walaupun jumlahnya kecil.</div>
    @endif
    <form action="{{ route('movements.store') }}" method="post">
        @csrf
        <div class="row transaction-steps">
            <div class="transaction-step">
                <span class="transaction-step-number">1</span>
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
            <div class="transaction-step">
                <span class="transaction-step-number">2</span>
                <label for="item_id">Barang</label>
                <select id="item_id" name="item_id" required>
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        <option
                            value="{{ $item->id }}"
                            data-unit="{{ $item->unit }}"
                            data-purchase-unit="{{ $item->purchase_unit ?? $item->unit }}"
                            data-conversion="{{ $item->purchase_unit_conversion ?? 1 }}"
                            data-approval-threshold="{{ $item->approval_threshold }}"
                            data-stocks='@json($item->locationStocks->pluck('stock', 'location_id'))'
                            @selected($selectedItemId == $item->id)
                        >{{ $item->code }} - {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="transaction-step">
                <span class="transaction-step-number">3</span>
                <label for="location_id">Lokasi/Unit Kerja</label>
                <select id="location_id" name="location_id" required @disabled(! $selectedItemId)>
                    <option value="">Pilih lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($selectedLocationId == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row">
            <div class="transaction-step">
                <span class="transaction-step-number">4</span>
                <label for="quantity">Jumlah</label>
                <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', request('quantity', 1)) }}" required @disabled(! $selectedItemId || ! $selectedLocationId)>
                <p class="muted" style="margin: 6px 0 0;">Barang masuk mengikuti satuan pembelian. Barang keluar mengikuti satuan pemakaian/stok.</p>
            </div>
            <div>
                <label for="movement_date">Tanggal</label>
                <input
                    id="movement_date"
                    name="movement_date"
                    type="date"
                    max="{{ now()->toDateString() }}"
                    value="{{ auth()->user()->isAdmin() ? old('movement_date', now()->toDateString()) : now()->toDateString() }}"
                    @readonly(! auth()->user()->isAdmin())
                    required
                >
                @unless (auth()->user()->isAdmin())
                    <p class="muted" style="margin: 6px 0 0;">Tanggal otomatis mengikuti tanggal pencatatan hari ini.</p>
                @endunless
            </div>
            <div>
                <label for="reference">Referensi</label>
                <input id="reference" name="reference" value="{{ old('reference') }}" placeholder="PO, DO, atau nomor dokumen">
            </div>
        </div>
        <section id="transaction-summary" class="transaction-summary" hidden aria-live="polite">
            <div class="transaction-summary-head">
                <div><span>Ringkasan Transaksi</span><strong id="summary-item">-</strong></div>
                <span id="summary-status" class="badge ok">Siap diproses</span>
            </div>
            <div class="transaction-summary-grid">
                <div><span>Stok Saat Ini</span><strong id="summary-stock">0</strong></div>
                <div><span>Jumlah Transaksi</span><strong id="summary-quantity">0</strong></div>
                <div><span>Perkiraan Stok Akhir</span><strong id="summary-final-stock">0</strong></div>
                <div><span>Proses Persetujuan</span><strong id="summary-approval">Langsung diproses</strong></div>
            </div>
            <p id="summary-conversion" class="muted" hidden></p>
        </section>
        <label for="notes">Catatan</label>
        <textarea id="notes" name="notes">{{ old('notes') }}</textarea>
        <div class="actions" style="margin-top: 16px;">
            <button id="submit-transaction" class="button" type="submit" @disabled(! $selectedItemId || ! $selectedLocationId)>Simpan Transaksi</button>
            <a class="button secondary" href="{{ route('movements.index') }}">Batal</a>
        </div>
    </form>

    <script>
        (() => {
            const typeSelect = document.getElementById('type');
            const itemSelect = document.getElementById('item_id');
            const locationSelect = document.getElementById('location_id');
            const quantityInput = document.getElementById('quantity');
            const submitButton = document.getElementById('submit-transaction');
            const summary = document.getElementById('transaction-summary');
            const summaryItem = document.getElementById('summary-item');
            const summaryStatus = document.getElementById('summary-status');
            const summaryStock = document.getElementById('summary-stock');
            const summaryQuantity = document.getElementById('summary-quantity');
            const summaryFinalStock = document.getElementById('summary-final-stock');
            const summaryApproval = document.getElementById('summary-approval');
            const summaryConversion = document.getElementById('summary-conversion');
            const currentUserIsAdmin = @json(auth()->user()->isAdmin());

            function updateSelectionInformation() {
                const option = itemSelect.selectedOptions[0];
                const hasItem = Boolean(itemSelect.value);
                const hasLocation = Boolean(locationSelect.value);
                const isOut = typeSelect.value === 'out';
                const isComplete = hasItem && hasLocation;

                locationSelect.disabled = !hasItem;
                quantityInput.disabled = !isComplete;
                summary.hidden = !isComplete;

                if (!isComplete) {
                    submitButton.disabled = true;
                    quantityInput.removeAttribute('max');
                    return;
                }

                const stocks = JSON.parse(option.dataset.stocks || '{}');
                const stock = Number(stocks[locationSelect.value] ?? 0);
                const inputQuantity = Math.max(0, Number(quantityInput.value || 0));
                const conversion = isOut ? 1 : Number(option.dataset.conversion || 1);
                const stockQuantity = inputQuantity * conversion;
                const finalStock = isOut ? stock - stockQuantity : stock + stockQuantity;
                const insufficientStock = isOut && stockQuantity > stock;
                const needsApproval = isOut
                    && !currentUserIsAdmin
                    && stockQuantity >= Number(option.dataset.approvalThreshold || 1);

                if (isOut) {
                    quantityInput.max = stock;
                } else {
                    quantityInput.removeAttribute('max');
                }

                summaryItem.textContent = option.textContent.trim();
                summaryStock.textContent = `${stock} ${option.dataset.unit}`;
                summaryQuantity.textContent = `${inputQuantity} ${isOut ? option.dataset.unit : option.dataset.purchaseUnit}`;
                summaryFinalStock.textContent = `${Math.max(0, finalStock)} ${option.dataset.unit}`;
                summaryApproval.textContent = needsApproval ? 'Menunggu persetujuan' : 'Langsung diproses';
                summaryConversion.hidden = isOut || conversion <= 1;
                summaryConversion.textContent = `Konversi: ${inputQuantity} ${option.dataset.purchaseUnit} × ${conversion} = ${stockQuantity} ${option.dataset.unit}`;

                summaryStatus.textContent = insufficientStock ? 'Stok tidak cukup' : (needsApproval ? 'Perlu persetujuan' : 'Siap diproses');
                summaryStatus.className = `badge ${insufficientStock ? 'rejected' : (needsApproval ? 'pending' : 'ok')}`;
                submitButton.disabled = insufficientStock || inputQuantity < 1;
            }

            typeSelect.addEventListener('change', updateSelectionInformation);
            itemSelect.addEventListener('change', function () {
                locationSelect.value = '';
                locationSelect.dispatchEvent(new Event('change', { bubbles: true }));
                updateSelectionInformation();
            });
            locationSelect.addEventListener('change', updateSelectionInformation);
            quantityInput.addEventListener('input', updateSelectionInformation);
            updateSelectionInformation();
        })();
    </script>
@endsection

@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Pusat Impor & Ekspor</h2>
            <p class="muted page-subtitle">Kelola pertukaran data master melalui satu halaman.</p>
        </div>
    </div>

    <div class="alert success">
        Urutan yang disarankan saat mengisi sistem baru: Kategori, Lokasi, Satuan, kemudian Barang.
    </div>

    <div class="data-exchange-list">
        <section class="card data-exchange-card" id="items">
            <div class="data-exchange-copy">
                <span class="eyebrow">MASTER UTAMA</span>
                <h3>Barang</h3>
                <p class="muted">Impor barang memerlukan kategori dan satuan aktif. Lokasi dapat dikosongkan.</p>
                <div class="actions">
                    <a class="button secondary compact" href="{{ route('items.import.template') }}"><x-button-icon icon="file" />Template CSV</a>
                    <a class="button secondary compact" href="{{ route('items.export') }}"><x-button-icon icon="download" />Ekspor Data</a>
                </div>
            </div>
            <form action="{{ route('items.import.preview') }}" method="post" enctype="multipart/form-data">
                @csrf
                <label for="items_csv">File CSV Barang</label>
                <input id="items_csv" name="csv_file" type="file" accept=".csv,text/csv" required>
                <span class="field-hint">Maksimal 2 MB. Data ditampilkan dalam pratinjau sebelum disimpan.</span>
                <button class="button form-actions" type="submit"><x-button-icon icon="upload" />Pratinjau Impor</button>
            </form>
        </section>

        @foreach ($references as $type => $definition)
            <section class="card data-exchange-card" id="{{ $type }}">
                <div class="data-exchange-copy">
                    <span class="eyebrow">MASTER REFERENSI</span>
                    <h3>{{ $definition['label'] }}</h3>
                    <p class="muted">{{ implode(' ', $definition['notes']) }}</p>
                    <div class="actions">
                        <a class="button secondary compact" href="{{ route('reference-imports.template', $type) }}"><x-button-icon icon="file" />Template CSV</a>
                        <a class="button secondary compact" href="{{ route('reference-imports.export', $type) }}"><x-button-icon icon="download" />Ekspor Data</a>
                        <a class="button secondary compact" href="{{ route($type.'.reference') }}"><x-button-icon icon="database" />Referensi Aktif</a>
                    </div>
                </div>
                <form action="{{ route('reference-imports.store', $type) }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <label for="{{ $type }}_csv">File CSV {{ $definition['label'] }}</label>
                    <input id="{{ $type }}_csv" name="csv_file" type="file" accept=".csv,text/csv" required>
                    <span class="field-hint">Maksimal 2 MB. File divalidasi seluruhnya sebelum data disimpan.</span>
                    <button class="button form-actions" type="submit" data-confirm="Impor master {{ $definition['label_lower'] }}? Data dengan kunci sama akan diperbarui."><x-button-icon icon="upload" />Proses Impor</button>
                </form>
            </section>
        @endforeach
    </div>

    @if (request('focus'))
        <script>document.addEventListener('DOMContentLoaded', () => document.getElementById(@json(request('focus')))?.scrollIntoView({ behavior: 'smooth', block: 'center' }));</script>
    @endif
@endsection

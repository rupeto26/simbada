@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Import Barang CSV</h2>
            <p class="muted" style="margin: 6px 0 0;">Upload file CSV untuk menambah atau memperbarui master barang.</p>
        </div>
    </div>
    <div class="grid">
        <form action="{{ route('items.import.preview') }}" method="post" enctype="multipart/form-data">
            @csrf
            <label for="csv_file">File CSV</label>
            <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" required>
            <div class="actions" style="margin-top: 16px;">
                <button class="button" type="submit">Preview Import</button>
                <a class="button secondary" href="{{ route('items.index') }}">Batal</a>
            </div>
        </form>
        <div class="card">
            <h3>Format Kolom</h3>
            <p class="muted">Baris pertama harus berisi header berikut:</p>
            <pre style="white-space: pre-wrap; background: #f8fafc; padding: 12px; border-radius: 8px;">code,name,category_code,category,location,unit,purchase_unit,purchase_unit_conversion,stock,minimum_stock,approval_threshold,is_priority,is_special_order,description</pre>
            <p class="muted">Kolom code boleh kosong jika category_code diisi. Sistem akan membuat nomor urut barang otomatis.</p>
            <p class="muted">Kategori, lokasi, satuan stok, dan satuan pembelian harus sama dengan data aktif pada master masing-masing. Untuk kategori, gunakan baris bertanda <strong>usable_for_item_import = ya</strong>. Import tidak membuat data master baru.</p>
            <p class="muted">Lokasi boleh dikosongkan jika barang belum memiliki lokasi utama.</p>
            <p class="muted">Jika kode barang sudah ada, datanya akan diperbarui.</p>
            <div class="actions form-actions">
                <a class="button secondary" href="{{ route('items.import.template') }}">Download Template</a>
                <a class="button secondary" href="{{ route('categories.reference') }}">Referensi Kategori</a>
                <a class="button secondary" href="{{ route('locations.reference') }}">Referensi Lokasi</a>
                <a class="button secondary" href="{{ route('units.reference') }}">Referensi Satuan</a>
            </div>
        </div>
    </div>
@endsection

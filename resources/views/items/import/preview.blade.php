@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Preview Import</h2>
            <p class="muted page-subtitle">{{ $totalRows }} baris terbaca. Periksa data sebelum impor.</p>
        </div>
    </div>
    @if ($importErrors)
        <div class="alert error">
            {{ count($importErrors) }} masalah ditemukan. Baris bermasalah akan dilewati jika import dilanjutkan.
        </div>
    @endif
    <div class="table-wrap">
        <table class="readable-table import-preview-table">
            <thead><tr><th>Kode Barang</th><th>Kode Kelompok</th><th>Nama</th><th>Kategori</th><th>Lokasi</th><th>Satuan</th><th>Satuan Pembelian</th><th>Konversi</th><th>Stok</th><th>Minimum</th><th>Batas Persetujuan</th><th>Prioritas</th><th>Khusus</th></tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ blank($row['code'] ?? null) ? 'Otomatis' : $row['code'] }}</td>
                        <td>{{ $row['category_code'] ?? '-' }}</td>
                        <td>{{ $row['name'] ?? '-' }}</td>
                        <td>{{ $row['category'] ?? '-' }}</td>
                        <td>{{ $row['location'] ?? '-' }}</td>
                        <td>{{ $row['unit'] ?? 'pcs' }}</td>
                        <td>{{ $row['purchase_unit'] ?? ($row['unit'] ?? 'pcs') }}</td>
                        <td>{{ $row['purchase_unit_conversion'] ?? 1 }}</td>
                        <td>{{ $row['stock'] ?? 0 }}</td>
                        <td>{{ $row['minimum_stock'] ?? 5 }}</td>
                        <td>{{ $row['approval_threshold'] ?? 10 }}</td>
                        <td>{{ $row['is_priority'] ?? 0 }}</td>
                        <td>{{ $row['is_special_order'] ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="actions" style="margin-top: 16px;">
        <form action="{{ route('items.import.store') }}" method="post" class="logout-form">
            @csrf
            <button class="button" type="submit"><x-button-icon icon="upload" />Konfirmasi Impor</button>
        </form>
        <a class="button secondary" href="{{ route('data-exchange.index', ['focus' => 'items']) }}">Upload Ulang</a>
    </div>
@endsection

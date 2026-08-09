@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Buat Request Barang</h2>
            <p class="muted" style="margin: 6px 0 0;">Gunakan form ini jika barang belum ada, merk berbeda, atau spesifikasinya tidak sesuai kebutuhan.</p>
        </div>
        <a class="button secondary" href="{{ route('item-requests.index') }}">Kembali</a>
    </div>

    <form action="{{ route('item-requests.store') }}" method="post">
        @csrf
        <label for="requested_name">Nama Barang yang Dibutuhkan</label>
        <input id="requested_name" name="requested_name" value="{{ old('requested_name') }}" placeholder="Contoh: Tinta Printer Epson 003 Hitam" required>
        <div class="row">
            <div>
                <label for="specification">Spesifikasi/Merk</label>
                <input id="specification" name="specification" value="{{ old('specification') }}" placeholder="Contoh: Epson 003, original, hitam">
            </div>
            <div>
                <label for="quantity">Jumlah</label>
                <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" required>
            </div>
            <div>
                <label for="unit">Satuan</label>
                <select id="unit" name="unit" required>
                    <option value="">Pilih satuan</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->symbol }}" @selected(old('unit', 'pcs') === $unit->symbol)>{{ $unit->name }} — {{ $unit->symbol }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="needed_date">Tanggal Dibutuhkan</label>
                <input id="needed_date" name="needed_date" type="date" value="{{ old('needed_date') }}">
            </div>
        </div>
        <label for="purpose">Keperluan</label>
        <textarea id="purpose" name="purpose" placeholder="Jelaskan kebutuhan, unit pengguna, atau alasan barang existing tidak sesuai.">{{ old('purpose') }}</textarea>
        <div class="actions" style="margin-top: 16px;">
            <button class="button" type="submit">Kirim Request</button>
            <a class="button secondary" href="{{ route('item-requests.index') }}">Batal</a>
        </div>
    </form>
@endsection

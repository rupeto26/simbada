@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Tambah Lokasi</h2><p class="muted page-subtitle">Tambahkan lokasi gudang atau unit kerja penyimpanan barang.</p></div><a class="button secondary" href="{{ route('locations.index') }}">Kembali</a></div>
    <form action="{{ route('locations.store') }}" method="post">
        @csrf
        @include('locations._form')
    </form>
@endsection

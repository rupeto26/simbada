@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Tambah Barang</h2><p class="muted page-subtitle">Lengkapi identitas, satuan, lokasi, dan aturan stok barang.</p></div><a class="button secondary" href="{{ route('items.index') }}">Kembali</a></div>
    <form action="{{ route('items.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @include('items._form')
    </form>
@endsection

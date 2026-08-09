@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Tambah Kategori</h2><p class="muted page-subtitle">Tambahkan kelompok baru untuk mengatur klasifikasi barang.</p></div><a class="button secondary" href="{{ route('categories.index') }}">Kembali</a></div>
    <form action="{{ route('categories.store') }}" method="post">
        @csrf
        @include('categories._form')
    </form>
@endsection

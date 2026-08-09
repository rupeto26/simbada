@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Edit Kategori</h2><p class="muted page-subtitle">Perbarui identitas dan struktur kategori barang.</p></div><a class="button secondary" href="{{ route('categories.index') }}">Kembali</a></div>
    <form action="{{ route('categories.update', $category) }}" method="post">
        @csrf
        @method('PUT')
        @include('categories._form', ['category' => $category])
    </form>
@endsection

@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Edit Barang</h2><p class="muted page-subtitle">Perbarui informasi master tanpa mengubah histori transaksi.</p></div><a class="button secondary" href="{{ route('items.index') }}">Kembali</a></div>
    <form action="{{ route('items.update', $item) }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('items._form', ['item' => $item])
    </form>
@endsection

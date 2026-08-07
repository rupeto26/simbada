@extends('layouts.app')

@section('content')
    <h2>Tambah Barang</h2>
    <form action="{{ route('items.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @include('items._form')
    </form>
@endsection

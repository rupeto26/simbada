@extends('layouts.app')

@section('content')
    <h2>Edit Barang</h2>
    <form action="{{ route('items.update', $item) }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('items._form', ['item' => $item])
    </form>
@endsection

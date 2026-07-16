@extends('layouts.app')

@section('content')
    <h2>Tambah Kategori</h2>
    <form action="{{ route('categories.store') }}" method="post">
        @csrf
        @include('categories._form')
    </form>
@endsection

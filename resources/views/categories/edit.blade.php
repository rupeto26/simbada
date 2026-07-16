@extends('layouts.app')

@section('content')
    <h2>Edit Kategori</h2>
    <form action="{{ route('categories.update', $category) }}" method="post">
        @csrf
        @method('PUT')
        @include('categories._form', ['category' => $category])
    </form>
@endsection

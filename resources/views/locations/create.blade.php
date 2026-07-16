@extends('layouts.app')

@section('content')
    <h2>Tambah Lokasi</h2>
    <form action="{{ route('locations.store') }}" method="post">
        @csrf
        @include('locations._form')
    </form>
@endsection

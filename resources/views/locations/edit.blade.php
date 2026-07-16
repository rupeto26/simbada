@extends('layouts.app')

@section('content')
    <h2>Edit Lokasi</h2>
    <form action="{{ route('locations.update', $location) }}" method="post">
        @csrf
        @method('PUT')
        @include('locations._form', ['location' => $location])
    </form>
@endsection

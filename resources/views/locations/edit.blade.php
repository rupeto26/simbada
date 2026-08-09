@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Edit Lokasi</h2><p class="muted page-subtitle">Perbarui nama dan keterangan lokasi penyimpanan.</p></div><a class="button secondary" href="{{ route('locations.index') }}">Kembali</a></div>
    <form action="{{ route('locations.update', $location) }}" method="post">
        @csrf
        @method('PUT')
        @include('locations._form', ['location' => $location])
    </form>
@endsection

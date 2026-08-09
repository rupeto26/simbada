@extends('layouts.app')
@section('content')
<div class="page-head">
    <div><h2>Edit Satuan</h2><p class="muted page-subtitle">Perubahan singkatan akan diterapkan ke data yang menggunakan satuan ini.</p></div>
    <a class="button secondary" href="{{ route('units.index') }}">Kembali</a>
</div>
<form action="{{ route('units.update', $unit) }}" method="post">@csrf @method('PUT') @include('units._form')</form>
@endsection

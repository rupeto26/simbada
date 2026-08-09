@extends('layouts.app')
@section('content')
<div class="page-head">
    <div><h2>Tambah Satuan</h2><p class="muted page-subtitle">Tambahkan satuan standar yang dapat digunakan di seluruh aplikasi.</p></div>
    <a class="button secondary" href="{{ route('units.index') }}">Kembali</a>
</div>
<form action="{{ route('units.store') }}" method="post">@csrf @include('units._form')</form>
@endsection

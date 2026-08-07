@extends('layouts.app')
@section('content')
<h2>Tambah Satuan</h2>
<form action="{{ route('units.store') }}" method="post">@csrf @include('units._form')</form>
@endsection

@extends('layouts.app')
@section('content')
<h2>Edit Satuan</h2>
<form action="{{ route('units.update', $unit) }}" method="post">@csrf @method('PUT') @include('units._form')</form>
@endsection

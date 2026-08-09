@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Edit Pengguna</h2><p class="muted page-subtitle">Perbarui profil, peran, dan status akun pengguna.</p></div><a class="button secondary" href="{{ route('users.index') }}">Kembali</a></div>
    <form action="{{ route('users.update', $user) }}" method="post">
        @csrf
        @method('PUT')
        @include('users._form', ['user' => $user])
    </form>
@endsection

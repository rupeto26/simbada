@extends('layouts.app')

@section('content')
    <div class="page-head"><div><h2>Tambah Pengguna</h2><p class="muted page-subtitle">Tambahkan akun dan tentukan peran akses aplikasi.</p></div><a class="button secondary" href="{{ route('users.index') }}">Kembali</a></div>
    <form action="{{ route('users.store') }}" method="post">
        @csrf
        @include('users._form')
    </form>
@endsection

@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Profil Saya</h2>
            <p class="muted" style="margin: 6px 0 0;">Perbarui data akun dan password Anda.</p>
        </div>
    </div>
    <form action="{{ route('profile.update') }}" method="post">
        @csrf
        @method('PUT')
        <div class="row">
            <div>
                <label for="name">Nama</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required>
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
            </div>
        </div>
        <div class="row">
            <div>
                <label for="password">Password Baru</label>
                <input id="password" name="password" type="password" placeholder="Kosongkan jika tidak diganti">
            </div>
            <div>
                <label for="password_confirmation">Konfirmasi Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password">
            </div>
        </div>
        <div class="actions" style="margin-top: 16px;">
            <button class="button" type="submit">Simpan Profil</button>
        </div>
    </form>
@endsection

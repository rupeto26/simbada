@extends('layouts.app')

@section('content')
    <div class="auth-shell">
        <section class="auth-intro">
            <h2>Daftar akses SIMBADA-SEKOPER</h2>
            <p>Registrasi mandiri akan membuat akun pengguna. Admin akan mengecek dan menyetujui akun sebelum bisa masuk ke aplikasi.</p>
            <div class="auth-visual">
                <img src="/icons/simba-logo.png" alt="Logo SIMBADA-SEKOPER">
            </div>
        </section>
        <section>
            <h2>Registrasi</h2>
            <form action="{{ route('register.store') }}" method="post">
                @csrf
                <label for="name">Nama</label>
                <input id="name" name="name" value="{{ old('name') }}" required autofocus>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required>
                <label for="password_confirmation">Konfirmasi Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required>
                <button class="button" type="submit" style="margin-top: 16px;">Daftar</button>
            </form>
            <p class="muted" style="margin-top: 14px;">Sudah punya akun? <a href="{{ route('login') }}">Login di sini</a>.</p>
        </section>
    </div>
@endsection

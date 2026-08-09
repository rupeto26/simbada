@extends('layouts.app')

@section('content')
    <div class="login-decorations" aria-hidden="true">
        <img class="login-decoration login-decoration-lamps" src="/images/login-lamps-decoration.png" alt="">
        <img class="login-decoration login-decoration-boxes" src="/images/login-boxes-decoration.png" alt="">
        <img class="login-decoration login-decoration-trolley" src="/images/login-trolley-decoration.png" alt="">
        <img class="login-decoration login-decoration-pallet" src="/images/login-pallet-decoration.png" alt="">
        <img class="login-decoration login-decoration-safety" src="/images/login-safety-decoration.png" alt="">
    </div>
    <div class="auth-shell login-auth-shell">
        <section class="auth-intro">
            <h2>Sekretariat Direktorat Jenderal Penanganan Sengketa dan Konflik Pertanahan</h2>
            <div class="auth-visual">
                <img src="/icons/simba-logo.png" alt="Logo SIMBADA-SKP">
            </div>
        </section>
        <section class="auth-form-card">
            <h2>Login</h2>
            <form action="{{ route('login.store') }}" method="post">
                @csrf
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required>
                <label style="display: flex; gap: 8px; align-items: center; font-weight: 400;">
                    <input name="remember" type="checkbox" value="1" style="width: auto;"> Ingat saya
                </label>
                <button class="button" type="submit" style="margin-top: 12px;">Masuk</button>
            </form>
            <p class="muted" style="margin-top: 14px;">Belum punya akun? <a href="{{ route('register') }}">Daftar mandiri</a>.</p>
        </section>
    </div>
@endsection

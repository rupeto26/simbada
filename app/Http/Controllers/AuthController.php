<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AuditLog;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            ...$data,
            'role' => 'pengguna',
            'status' => 'pending',
        ]);

        AuditLog::record('user.register', 'User mendaftar dan menunggu approval.', $user);

        return redirect()->route('login')->with('success', 'Registrasi berhasil. Akun Anda menunggu approval admin.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Email atau password tidak sesuai.',
            ])->onlyInput('email');
        }

        if (! Auth::user()->isApproved()) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Akun Anda belum disetujui admin atau sudah ditolak.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        AuditLog::record('auth.login', 'User login ke aplikasi.');

        return redirect()->intended(route('dashboard'))->with('show_login_summary', true);
    }

    public function logout(Request $request)
    {
        AuditLog::record('auth.logout', 'User logout dari aplikasi.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

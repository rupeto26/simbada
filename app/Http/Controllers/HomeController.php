<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    public function __invoke()
    {
        $user = request()->user();

        request()->session()->keep('show_login_summary');

        if ($user->isVerifikator()) {
            return redirect()->route('movements.index');
        }

        if ($user->isPengelola()) {
            return redirect()->route('stock.index', ['sort' => 'lowest']);
        }

        if ($user->isPengguna()) {
            return redirect()->route('catalog.index');
        }

        return redirect()->route('dashboard');
    }
}

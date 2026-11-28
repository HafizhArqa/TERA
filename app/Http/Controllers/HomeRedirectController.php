<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class HomeRedirectController extends Controller
{
    /**
     * Arahkan pengguna ke dashboard sesuai role atau halaman login jika belum terautentikasi.
     */
    public function __invoke(): RedirectResponse
    {
        if (auth()->check()) {
            if (strtolower((string) auth()->user()->role) === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('pelanggan.dashboard');
        }

        return redirect()->route('login');
    }
}


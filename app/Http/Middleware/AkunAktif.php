<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Guru yang dinonaktifkan admin otomatis dikeluarkan, termasuk bila sedang login.
class AkunAktif
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->role === 'guru' && $user->guru?->status === 'nonaktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => 'Akun guru ini sudah dinonaktifkan. Hubungi admin sekolah.']);
        }

        return $next($request);
    }
}

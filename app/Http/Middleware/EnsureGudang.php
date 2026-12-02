<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureGudang
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check() || ! in_array(Auth::user()->role, ['gudang', 'admin'], true)) {
            return redirect('/')->withErrors(['akses' => 'Halaman khusus petugas gudang.']);
        }

        return $next($request);
    }
}

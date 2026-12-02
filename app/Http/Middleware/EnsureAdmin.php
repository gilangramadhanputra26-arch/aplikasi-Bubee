<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect('/login')->withErrors(['akses' => 'Silakan login sebagai Admin terlebih dahulu.']);
        }
        if (Auth::user()->role === 'gudang') {
            return redirect('/gudang')->withErrors(['akses' => 'Akses ditolak: halaman ini khusus Admin/Owner.']);
        }
        if (Auth::user()->role !== 'admin') {
            return redirect('/')->withErrors(['akses' => 'Halaman khusus admin.']);
        }

        return $next($request);
    }
}

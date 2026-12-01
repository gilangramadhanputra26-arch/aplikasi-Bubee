@extends('layouts.app')
@section('title','Login')
@section('back', '/')
@section('content')
<div class="auth-split">
<div class="auth-side p-6 text-white shadow-card relative overflow-hidden" style="background:var(--hex),linear-gradient(150deg,#050B2E,#1D4ED8);border-radius:2rem">
<div class="absolute w-52 h-52 bg-cyan-400/30 blur-3xl -right-10 -top-10"></div>
<div class="flex items-center gap-3 relative">
<img src="/images/logo-bubee.png" class="w-16 h-16 rounded-2xl bg-white p-1" style="box-shadow:0 0 22px rgba(56,225,255,.6)">
<div class="hexbee" style="width:44px;height:49px">
    <svg class="w-6 h-6 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2C8 2 5 5 5 9c0 2.2 1 4.2 2.5 5.5L7 20l5-2 5 2-.5-5.5C18 13.2 19 11.2 19 9c0-4-3-7-7-7z"/><path d="M9 10h6M8 14h8"/></svg>
</div>
</div>
<div class="font-extrabold text-xl mt-3 relative">Masuk ke Bubee</div>
<div class="text-xs opacity-80 relative mt-1">Platform E-Commerce & Distribusi Tumbler Premium Indonesia</div>

<div class="mt-4 pt-3 border-t border-white/15 relative space-y-2 text-xs">
    <div class="flex items-center gap-2 text-cyan-200">
        <svg class="w-4 h-4 text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        <span>Garansi Kualitas & Produk 100% Original</span>
    </div>
    <div class="flex items-center gap-2 text-cyan-200">
        <svg class="w-4 h-4 text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        <span>Pilihan Varian Lengkap & Pengiriman Cepat</span>
    </div>
    <div class="flex items-center gap-2 text-cyan-200">
        <svg class="w-4 h-4 text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        <span>Keamanan Terjamin dengan Cloudflare Protection</span>
    </div>
</div>
</div>

<div class="auth-form glass shadow-card p-6" style="border-radius:2rem">
<!-- Tombol Masuk dengan Google -->
<a href="/auth/google" class="w-full py-3 px-4 rounded-2xl border border-slate-200 hover:bg-slate-50 transition active:scale-98 flex items-center justify-center gap-3 font-bold text-sm text-slate-700 shadow-sm bg-white hover:border-slate-300">
    <svg class="w-5 h-5" viewBox="0 0 24 24">
        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
    </svg>
    <span>Masuk dengan Google</span>
</a>

<div class="my-3.5 flex items-center gap-3" style="display:flex;align-items:center;gap:12px;margin:14px 0;">
    <div class="h-px bg-slate-200 flex-1" style="flex:1;height:1px;background-color:#e2e8f0;"></div>
    <span class="text-xs text-slate-400 font-medium shrink-0 whitespace-nowrap" style="font-size:12px;color:#94a3b8;font-weight:500;white-space:nowrap;flex-shrink:0;">atau masuk dengan email</span>
    <div class="h-px bg-slate-200 flex-1" style="flex:1;height:1px;background-color:#e2e8f0;"></div>
</div>

<form method="POST" action="/login" class="space-y-2">@csrf
<input name="email" type="email" value="{{ old('email') }}" placeholder="Email" class="w-full rounded-2xl px-4 py-3 text-sm text-slate-900 border border-blue-100" required autocomplete="email">
<input name="password" type="password" placeholder="Password" class="w-full rounded-2xl px-4 py-3 text-sm text-slate-900 border border-blue-100" required autocomplete="current-password">
<div class="flex justify-end pr-1">
<a href="/lupa-password" class="text-xs text-blue-600 hover:text-blue-800 font-bold hover:underline">Lupa password?</a>
</div>
<input type="text" name="website" value="" style="display:none!important" tabindex="-1" autocomplete="off" aria-hidden="true">

@php
$tsAktif = \App\Services\Turnstile::aktif();
$tsSite = \App\Services\Turnstile::siteKey();
@endphp
@if($tsAktif && $tsSite)
<div class="my-2 flex justify-center">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <div class="cf-turnstile" data-sitekey="{{ $tsSite }}" data-theme="light"></div>
</div>
@endif

<button type="submit" class="w-full font-extrabold py-3 rounded-2xl text-white transition active:scale-98 flex items-center justify-center gap-2" style="background:linear-gradient(90deg,#0B2A6B,#1D4ED8)">
    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
    <span>Masuk</span>
</button>
</form>

<a href="/register" class="block text-center text-sm mt-3 text-slate-600">Belum punya akun? <b class="text-blue-700 hover:underline">Daftar →</b></a>
</div>
</div>
@endsection

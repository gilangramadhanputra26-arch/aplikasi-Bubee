<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gudang Bubee Web • @yield('title','Dashboard')</title>
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#065f46">
<link rel="icon" href="/images/logo-bubee.png">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{boxShadow:{card:'0 8px 24px rgba(15,23,42,.08)'}}}}</script>
<style>
:root{--line:#e2f2eb}
*{-webkit-tap-highlight-color:transparent}
html{scroll-behavior:smooth}
body{font-family:'Plus Jakarta Sans',sans-serif;margin:0;min-height:100vh;background:radial-gradient(1000px 380px at 20% -120px,#ccfbf1 0%,#f0fdf9 55%,#f4faf7 100%);color:#0f172a}
::selection{background:#059669;color:#fff}
a,button{transition:filter .15s ease,transform .15s ease,background .15s ease}
a:active,button:active{filter:brightness(.96)}
:focus-visible{outline:2px solid #059669;outline-offset:2px;border-radius:8px}
/* Sidebar Gudang */
.gside{scrollbar-width:thin;scrollbar-color:#0f766e transparent}
.gside::-webkit-scrollbar{width:8px}
.gside::-webkit-scrollbar-thumb{background:#0f766e;border-radius:9999px}
.gside a{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:12px;font-size:13px;font-weight:700;color:#a7f3d0;text-decoration:none;margin-bottom:3px}
.gside a svg{width:18px;height:18px;flex-shrink:0;transition:transform .15s ease}
.gside a:hover{background:rgba(255,255,255,.09);color:#fff;transform:translateX(2px)}
.gside a:hover svg{transform:scale(1.08)}
.gside a.active{background:linear-gradient(135deg,#059669,#0d9488);color:#fff;box-shadow:0 4px 14px rgba(5,150,105,.45)}
.gtopbar{box-shadow:0 4px 20px rgba(6,78,59,.3)}
main .shadow-card,main .shadow{box-shadow:0 8px 24px rgba(15,23,42,.08)}
main table{border-collapse:separate;border-spacing:0;width:100%}
main table thead th{position:sticky;top:0;background:#ecfdf5;z-index:1}
main table tbody tr{transition:background .12s ease}
main table tbody tr:hover{background:#f0fdf9}
main table tbody tr:last-child td:first-child{border-bottom-left-radius:1.25rem}
main table tbody tr:last-child td:last-child{border-bottom-right-radius:1.25rem}
main input:not([type=checkbox]):not([type=radio]):not([type=file]),main select,main textarea{transition:border-color .15s ease,box-shadow .15s ease;background:#fff}
main input:not([type=checkbox]):not([type=radio]):not([type=file]):focus,main select:focus,main textarea:focus{border-color:#059669 !important;box-shadow:0 0 0 3px rgba(5,150,105,.15);outline:none}
main input[type=file]{cursor:pointer}
</style>
</head>
<body>
@php
    $seg2 = request()->segment(2) ?? '';
    $gUser = auth()->user();
    $menungguCekBadge = \App\Models\Penerimaan::whereIn('status', ['dicatat', 'hitung_ulang'])
        ->when($gUser && $gUser->role === 'gudang', fn ($q) => $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhere('assigned_to', $gUser->id)))
        ->count();
@endphp
<div class="flex" style="min-height:100vh">
<aside class="gside hidden lg:block w-60 flex-none sticky top-0 h-screen overflow-y-auto p-3" style="background:#022c22">
    <div class="flex items-center gap-2.5 px-2 py-3">
        <img src="/images/logo-bubee.png" alt="Bubee" style="width:36px;height:36px;border-radius:10px;background:#fff;padding:2px">
        <div>
            <span style="font-weight:800;letter-spacing:.12em;color:#fff;font-size:13px;display:block">BUBEE GUDANG</span>
            <span style="font-size:10px;font-weight:700;color:#6ee7b7;letter-spacing:.06em">PORTAL OPERASIONAL</span>
        </div>
    </div>

    <div style="font-size:10px;font-weight:800;letter-spacing:.12em;color:#34d399;padding:10px 12px 4px">UTAMA</div>
    <a href="/gudang" class="{{ $seg2 == '' ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1.5"/><rect width="7" height="5" x="14" y="3" rx="1.5"/><rect width="7" height="9" x="14" y="12" rx="1.5"/><rect width="7" height="5" x="3" y="16" rx="1.5"/></svg>
        <span>Dashboard Gudang</span>
    </a>
    <a href="/gudang/penerimaan" class="{{ $seg2 == 'penerimaan' ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        <span class="flex-1">Cek Kedatangan</span>
        @if($menungguCekBadge > 0)
            <span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full">{{ $menungguCekBadge > 99 ? '99+' : $menungguCekBadge }}</span>
        @endif
    </a>

    <div style="font-size:10px;font-weight:800;letter-spacing:.12em;color:#34d399;padding:12px 12px 4px">INVENTARIS GUDANG</div>
    <a href="/gudang/stok" class="{{ $seg2 == 'stok' ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>
        <span>Stok Gudang Ready</span>
    </a>
    <a href="/gudang/opname" class="{{ $seg2 == 'opname' ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect width="8" height="4" x="8" y="3" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
        <span>Stock Opname</span>
    </a>
    <a href="/gudang/stok-keluar" class="{{ $seg2 == 'stok-keluar' ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M9 12h6"/></svg>
        <span>Stok Keluar Manual</span>
    </a>
    <a href="/gudang/mutasi" class="{{ $seg2 == 'mutasi' ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h13"/><path d="M14 3.5 17.5 7 14 10.5"/><path d="M20 17H7"/><path d="M10 13.5 6.5 17 10 20.5"/></svg>
        <span>Riwayat Mutasi</span>
    </a>

    <div style="font-size:10px;font-weight:800;letter-spacing:.12em;color:#34d399;padding:12px 12px 4px">LAINNYA</div>
    @if(auth()->check() && auth()->user()->role === 'admin')
    <a href="/admin" style="background:rgba(124,58,237,.22);color:#e9d5ff;border:1px solid rgba(167,139,250,.3)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        <span>Kembali ke Admin</span>
    </a>
    @endif
    <a href="/akun">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.6"/><path d="M4.5 20c1.4-3.8 4.2-5.5 7.5-5.5s6.1 1.7 7.5 5.5"/></svg>
        <span>Akun Saya</span>
    </a>
    <a href="/tampilan/hp">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>
        <span>Versi HP</span>
    </a>
</aside>

<div class="flex-1 min-w-0">
<header class="gtopbar sticky top-0 z-40 px-5 py-3 flex items-center gap-3" style="background:linear-gradient(120deg,#064e3b,#059669 60%,#0d9488);border-bottom:1px solid rgba(255,255,255,.2)">
    <details class="lg:hidden relative">
        <summary class="list-none cursor-pointer font-extrabold text-white px-2 py-1 rounded-lg bg-white/15">☰</summary>
        <div class="absolute left-0 top-10 w-56 bg-white rounded-2xl shadow-xl border border-emerald-100 p-2 space-y-1 z-50 text-xs font-bold text-slate-700">
            <a href="/gudang" class="block px-3 py-2 rounded-xl hover:bg-emerald-50">Dashboard Gudang</a>
            <a href="/gudang/penerimaan" class="block px-3 py-2 rounded-xl hover:bg-emerald-50">Cek Kedatangan @if($menungguCekBadge>0)({{ $menungguCekBadge }})@endif</a>
            <a href="/gudang/stok" class="block px-3 py-2 rounded-xl hover:bg-emerald-50">Stok Gudang Ready</a>
            <a href="/gudang/opname" class="block px-3 py-2 rounded-xl hover:bg-emerald-50">Stock Opname</a>
            <a href="/gudang/stok-keluar" class="block px-3 py-2 rounded-xl hover:bg-emerald-50">Stok Keluar Manual</a>
            <a href="/gudang/mutasi" class="block px-3 py-2 rounded-xl hover:bg-emerald-50">Riwayat Mutasi</a>
            @if(auth()->check() && auth()->user()->role === 'admin')
            <a href="/admin" class="block px-3 py-2 rounded-xl bg-purple-50 text-purple-800">← Kembali ke Admin</a>
            @endif
        </div>
    </details>
    <span class="inline-flex items-center gap-1.5 font-extrabold text-white text-xs tracking-wider uppercase">
        <svg class="w-4 h-4 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>
        <span>MODE GUDANG</span>
    </span>

    <div class="hidden md:inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-white text-xs font-semibold backdrop-blur-sm shadow-inner">
        <svg class="w-3.5 h-3.5 text-emerald-200 animate-pulse shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span id="realtime-clock-gudang" class="tracking-wide font-mono font-bold">{{ now()->translatedFormat('l, d M Y') }} • {{ now()->format('H:i:s') }} WIB</span>
    </div>

    <span style="flex:1"></span>
    @include('partials.inapp-notif-bell')
    @if($menungguCekBadge > 0)
    <a href="/gudang/penerimaan?tab=menunggu" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-400 text-slate-900 font-extrabold text-xs shadow-sm" style="text-decoration:none">
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>
        <span>{{ $menungguCekBadge }} Antrean QC</span>
    </a>
    @endif
    @if(auth()->check())
        <span class="text-white text-xs font-bold">{{ auth()->user()->name }}</span>
    @endif
    <form method="POST" action="/logout" style="margin:0">@csrf<button style="background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.25);color:#fff;border-radius:10px;padding:7px 12px;font-size:11px;font-weight:800;cursor:pointer">Keluar</button></form>
</header>

<main class="max-w-6xl mx-auto px-5 py-6">
    @if(session('ok'))<div style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:13px;padding:10px 12px;border-radius:12px;margin-bottom:12px;font-weight:600">✓ {{ session('ok') }}</div>@endif
    @if($errors->any())<div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13px;padding:10px 12px;border-radius:12px;margin-bottom:12px">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif
    @yield('content')
</main>
</div>
</div>
<script>
(function() {
    function updateLiveClock() {
        const el = document.getElementById('realtime-clock-gudang');
        if (!el) return;
        const now = new Date();
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        el.textContent = days[now.getDay()] + ', ' + String(now.getDate()).padStart(2, '0') + ' ' + months[now.getMonth()] + ' ' + now.getFullYear() + ' • ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0') + ' WIB';
    }
    setInterval(updateLiveClock, 1000);
    updateLiveClock();
})();
</script>
</body>
</html>

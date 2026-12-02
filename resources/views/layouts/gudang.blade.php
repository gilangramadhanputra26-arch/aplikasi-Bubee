<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Gudang Bubee • @yield('title','Dashboard')</title>
<meta name="theme-color" content="#065f46">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/images/logo-bubee.png">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{boxShadow:{card:'0 8px 24px rgba(15,23,42,.08)'}}}}</script>
<style>
body{background:#ecfdf5;font-family:'Plus Jakarta Sans',sans-serif;min-height:100dvh;margin:0}
.app-shell{max-width:480px;margin:0 auto;min-height:100dvh;background:#fff;padding-bottom:78px;overflow-x:clip;box-shadow:0 0 40px rgba(15,23,42,.08)}
.hdr{position:sticky;top:0;z-index:40;background:linear-gradient(120deg,#064e3b 0%,#059669 60%,#0d9488 100%);overflow:visible}
.hdr-row{position:relative;display:flex;align-items:center;gap:10px;padding:11px 14px}
.logo{width:38px;height:38px;border-radius:12px;object-fit:cover;background:#fff;padding:2px;box-shadow:0 2px 10px rgba(0,0,0,.22)}
.brand{font-weight:800;letter-spacing:.14em;font-size:15px;color:#fff;line-height:1}
.brand small{display:block;font-weight:600;letter-spacing:.05em;font-size:9px;color:rgba(255,255,255,.8);margin-top:3px}
.abtn{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:12px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.25);color:#fff;cursor:pointer;text-decoration:none}
.abtn svg{width:19px;height:19px}
.hmenu{position:relative}
.hmenu summary{list-style:none}
.hmenu summary::-webkit-details-marker{display:none}
.hdrop{position:absolute;right:0;top:44px;width:230px;background:#fff;border:1px solid #d1fae5;border-radius:16px;box-shadow:0 16px 40px rgba(6,78,59,.25);padding:6px;z-index:60}
.hdrop-label{font-size:10px;font-weight:800;letter-spacing:.08em;color:#059669;padding:8px 10px 4px;text-transform:uppercase}
.hdrop-sep{height:1px;background:#f1f5f9;margin:4px 6px}
.hdrop a{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:11px;font-size:12px;font-weight:700;color:#334155;text-decoration:none}
.hdrop a svg{width:18px;height:18px;color:#059669}
.hdrop a.active{background:#ecfdf5;color:#065f46}
.bottom-nav{position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:100%;max-width:480px;background:rgba(255,255,255,.96);backdrop-filter:blur(12px);border-top:1px solid #e5e9f0;display:flex;z-index:50;padding:6px 4px calc(6px + env(safe-area-inset-bottom))}
.bnav{flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;padding:4px 2px;color:#94a3b8;font-size:9px;font-weight:700;text-decoration:none;position:relative}
.bnav .pic{display:flex;align-items:center;justify-content:center;width:44px;height:28px;border-radius:9999px}
.bnav svg{width:21px;height:21px}
.bnav.active{color:#059669}
.bnav.active .pic{background:#d1fae5}
.toast{margin:10px 12px 0;font-size:13px;padding:10px 12px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-weight:600}
</style>
</head>
<body>
@php
    $seg2 = request()->segment(2) ?? '';
    $gUserM = auth()->user();
    $menungguCekBadgeM = \App\Models\Penerimaan::whereIn('status', ['dicatat', 'hitung_ulang'])
        ->when($gUserM && $gUserM->role === 'gudang', fn ($q) => $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhere('assigned_to', $gUserM->id)))
        ->count();
@endphp
<div class="app-shell">
<header class="hdr">
<div class="hdr-row">
    @hasSection('back')<a href="@yield('back')" class="abtn" title="Kembali"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 5.5 8 12l6.5 6.5"/></svg></a>@endif
    <a href="/gudang"><img src="/images/logo-bubee.png" class="logo" alt="Bubee"></a>
    <div style="flex:1;min-width:0">
        <div class="brand">BUBEE GUDANG<small id="mobile-gudang-clock" style="font-family:monospace;letter-spacing:0">{{ now()->translatedFormat('d M Y') }} • {{ now()->format('H:i:s') }} WIB</small></div>
    </div>
    @include('partials.inapp-notif-bell', ['compact' => true])
    <details class="hmenu">
        <summary class="abtn" title="Menu gudang"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg></summary>
        <div class="hdrop">
            <div class="hdrop-label">Portal Gudang</div>
            <a href="/gudang" class="{{ $seg2==''?'active':'' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3.5 10.5 12 3.5l8.5 7"/><path d="M5.5 9v11h4.5v-6h4v6h4.5V9"/></svg>Dashboard</a>
            <a href="/gudang/penerimaan" class="{{ $seg2=='penerimaan'?'active':'' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg><span class="flex-1">Cek Kedatangan</span>@if($menungguCekBadgeM>0)<span class="bg-rose-500 text-white text-[10px] font-black px-1.5 py-0.5 rounded-full">{{ $menungguCekBadgeM }}</span>@endif</a>
            <a href="/gudang/stok" class="{{ $seg2=='stok'?'active':'' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>Stok Gudang Ready</a>
            <a href="/gudang/opname" class="{{ $seg2=='opname'?'active':'' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3 8-8"/><path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/></svg>Stock Opname</a>
            <a href="/gudang/stok-keluar" class="{{ $seg2=='stok-keluar'?'active':'' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M9 12h6"/></svg>Stok Keluar Manual</a>
            <a href="/gudang/mutasi" class="{{ $seg2=='mutasi'?'active':'' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h13"/><path d="M14 3.5 17.5 7 14 10.5"/><path d="M20 17H7"/><path d="M10 13.5 6.5 17 10 20.5"/></svg>Riwayat Mutasi</a>
            <div class="hdrop-sep"></div>
            @if(auth()->check() && auth()->user()->role === 'admin')
            <a href="/admin" style="color:#6d28d9"><svg viewBox="0 0 24 24" fill="none" stroke="#6d28d9" stroke-width="1.8"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>Kembali ke Admin</a>
            @endif
            <a href="/akun"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3.6"/><path d="M4.5 20c1.4-3.8 4.2-5.5 7.5-5.5s6.1 1.7 7.5 5.5"/></svg>Akun Saya</a>
            <a href="/tampilan/web"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>Versi Web</a>
        </div>
    </details>
    <form method="POST" action="/logout" style="margin:0">@csrf<button class="abtn" title="Keluar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h8"/><path d="M10 12h11"/><path d="M18 8.5 21.5 12 18 15.5"/></svg></button></form>
</div>
</header>
@if(session('ok'))<div class="toast">✓ {{ session('ok') }}</div>@endif
@if($errors->any())<div class="toast" style="background:#fef2f2;border-color:#fecaca;color:#991b1b">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif
<main style="padding:12px">@yield('content')</main>
<nav class="bottom-nav" aria-label="Navigasi bawah gudang">
    <a href="/gudang" class="bnav {{ $seg2==''?'active':'' }}"><span class="pic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3.5 10.5 12 3.5l8.5 7"/><path d="M5.5 9v11h4.5v-6h4v6h4.5V9"/></svg></span>Home</a>
    <a href="/gudang/penerimaan" class="bnav {{ $seg2=='penerimaan'?'active':'' }}"><span class="pic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg></span>QC @if($menungguCekBadgeM>0)<span style="position:absolute;top:2px;right:12px;background:#ef4444;color:#fff;font-size:9px;font-weight:800;min-width:16px;height:16px;line-height:16px;text-align:center;border-radius:9999px;padding:0 3px">{{ $menungguCekBadgeM }}</span>@endif</a>
    <a href="/gudang/stok" class="bnav {{ $seg2=='stok'?'active':'' }}"><span class="pic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg></span>Stok</a>
    <a href="/gudang/opname" class="bnav {{ $seg2=='opname'?'active':'' }}"><span class="pic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3 8-8"/><path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/></svg></span>Opname</a>
    <a href="/gudang/mutasi" class="bnav {{ $seg2=='mutasi'?'active':'' }}"><span class="pic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h13"/><path d="M14 3.5 17.5 7 14 10.5"/><path d="M20 17H7"/><path d="M10 13.5 6.5 17 10 20.5"/></svg></span>Mutasi</a>
</nav>
</div>
<script>
setTimeout(()=>{document.querySelectorAll('.toast').forEach(t=>t.style.display='none')},4500);
document.addEventListener('click',e=>{document.querySelectorAll('.hmenu[open]').forEach(d=>{if(!d.contains(e.target))d.removeAttribute('open')})});
(function() {
    function updateMobileClock() {
        const el = document.getElementById('mobile-gudang-clock');
        if (!el) return;
        const now = new Date();
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        el.textContent = String(now.getDate()).padStart(2, '0') + ' ' + months[now.getMonth()] + ' ' + now.getFullYear() + ' • ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0') + ' WIB';
    }
    setInterval(updateMobileClock, 1000);
    updateMobileClock();
})();
</script>
</body>
</html>

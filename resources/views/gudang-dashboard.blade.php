@extends('layouts.gudang')
@section('title','Dashboard Gudang')
@section('content')

<div class="rounded-3xl p-4 text-white shadow-card mb-3" style="background:linear-gradient(135deg,#064e3b,#059669 65%,#0d9488)">
    <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-200">Portal Staff Gudang</div>
    <div class="font-extrabold text-lg mt-0.5">Halo, {{ auth()->user()->name }} 👋</div>
    <div class="text-xs text-emerald-100 mt-1">Barang lolos QC masuk ke <b>Stok Gudang Ready</b>. Admin yang memutuskan kapan rilis ke katalog pembeli.</div>
</div>

@if($sesiOpnameAktif)
<a href="/gudang/opname/{{ $sesiOpnameAktif->id }}" class="block mb-3 rounded-2xl p-3.5 bg-amber-50 border border-amber-300 text-amber-900" style="text-decoration:none">
    <div class="font-extrabold text-xs">⚡ Lanjutkan Stock Opname Gudang #{{ $sesiOpnameAktif->id }}</div>
    <div class="text-[11px] text-amber-700 mt-0.5">Terisi {{ $sesiOpnameAktif->terisi() }}/{{ $sesiOpnameAktif->total() }} varian • Tap untuk lanjut →</div>
</a>
@endif

<div class="grid grid-cols-2 gap-2.5 mb-3">
    <a href="/gudang/penerimaan?tab=menunggu" class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Antrean QC</div>
        <div class="text-2xl font-black mt-0.5 {{ $menungguQC > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $menungguQC }}</div>
        <div class="text-[10px] text-slate-500">Surat jalan baru</div>
    </a>
    <a href="/gudang/stok?filter=ready_gudang" class="bg-emerald-50 rounded-2xl shadow-card p-3.5 border border-emerald-200 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-emerald-700">Ready Gudang</div>
        <div class="text-2xl font-black mt-0.5 text-emerald-800">{{ number_format($totalReadyGudang) }}</div>
        <div class="text-[10px] text-emerald-700">{{ $skuSiapRilis }} produk siap rilis</div>
    </a>
    <a href="/gudang/penerimaan?tab=bermasalah" class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Klaim Aktif</div>
        <div class="text-2xl font-black mt-0.5 {{ $bermasalah > 0 ? 'text-amber-600' : 'text-slate-700' }}">{{ $bermasalah }}</div>
        <div class="text-[10px] text-slate-500">Barang bermasalah</div>
    </a>
    <a href="/gudang/stok?filter=kritis_katalog" class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Katalog Menipis</div>
        <div class="text-2xl font-black mt-0.5 text-sky-700">{{ $katalogMenipis }}</div>
        <div class="text-[10px] text-slate-500">Stok katalog ≤ 10</div>
    </a>
</div>

<div class="grid grid-cols-2 gap-2 mb-4">
    <a href="/gudang/stok-keluar" class="bg-white border border-slate-200 rounded-2xl p-3 text-center text-xs font-extrabold text-slate-700" style="text-decoration:none">📤 Lapor Stok Keluar</a>
    <a href="/gudang/opname" class="bg-white border border-emerald-200 rounded-2xl p-3 text-center text-xs font-extrabold text-emerald-800" style="text-decoration:none">📋 Stock Opname</a>
</div>

<div class="bg-white rounded-3xl shadow-card p-4 border border-slate-100 mb-3">
    <div class="flex items-center justify-between mb-2">
        <b class="text-sm text-slate-900">Antrean Cek Kedatangan</b>
        <a href="/gudang/penerimaan" class="text-[11px] font-extrabold text-emerald-700" style="text-decoration:none">Semua →</a>
    </div>
    @forelse($antrean as $p)
    <a href="/gudang/penerimaan/{{ $p->id }}" class="block p-3 rounded-2xl bg-slate-50 border border-slate-100 mb-2" style="text-decoration:none">
        <div class="flex items-center justify-between gap-2">
            <b class="text-xs text-slate-900 truncate">{{ $p->no_surat_jalan }} @if($p->blind_count)<span class="px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px]">🔒 BLIND</span>@endif</b>
            <span class="px-2 py-0.5 rounded-lg bg-emerald-600 text-white text-[10px] font-extrabold shrink-0">Cek QC</span>
        </div>
        <div class="text-[11px] text-slate-500 mt-0.5">{{ $p->supplier ?: 'Tanpa supplier' }} • @if($p->blind_count){{ $p->items_count }} jenis barang (Hitung Fisik)@else{{ $p->items_count }} item ({{ $p->items->sum('qty_klaim') }} pcs)@endif</div>
        <div class="text-[10px] text-slate-400 mt-0.5">Dicatat: {{ $p->created_at->format('d M Y, H:i') }} WIB</div>
    </a>
    @empty
    <div class="text-center py-5 text-xs text-slate-400">Tidak ada antrean QC saat ini ✅</div>
    @endforelse
</div>

<div class="bg-white rounded-3xl shadow-card p-4 border border-slate-100">
    <div class="flex items-center justify-between mb-2">
        <b class="text-sm text-slate-900">Mutasi Gudang Terbaru</b>
        <a href="/gudang/mutasi" class="text-[11px] font-extrabold text-emerald-700" style="text-decoration:none">Semua →</a>
    </div>
    @forelse($mutasiTerbaru as $m)
    <div class="flex items-center justify-between gap-2 py-2 border-b border-slate-100 last:border-b-0 text-xs">
        <div class="min-w-0">
            <div class="font-bold text-slate-800 truncate">{{ $m->product->nama ?? 'Produk' }}</div>
            <div class="text-[10px] text-slate-500 truncate">{{ $m->keterangan }}</div>
        </div>
        <span class="px-2 py-0.5 rounded-lg text-[11px] font-black shrink-0 {{ $m->tipe === 'masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">{{ $m->tipe === 'masuk' ? '+' : '−' }}{{ $m->qty }}</span>
    </div>
    @empty
    <div class="text-center py-4 text-xs text-slate-400">Belum ada aktivitas gudang.</div>
    @endforelse
</div>
@endsection

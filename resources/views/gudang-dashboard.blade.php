@extends('layouts.gudang')
@section('title','Dashboard Gudang')
@section('content')

<div class="rounded-3xl p-4 text-white shadow-card mb-3" style="background:linear-gradient(135deg,#064e3b,#059669 65%,#0d9488)">
    <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-200">Portal Staff Gudang</div>
    <div class="font-extrabold text-lg mt-0.5">Halo, {{ auth()->user()->name }}</div>
    <div class="text-xs text-emerald-100 mt-1">Hasil QC dikirim ke Admin. Setelah di-ACC Admin, barang bagus masuk ke <b>Stok Gudang Ready</b> dan siap dirilis Admin ke katalog.</div>
</div>

@if($sesiOpnameAktif)
<a href="/gudang/opname/{{ $sesiOpnameAktif->id }}" class="block mb-3 rounded-2xl p-3.5 bg-amber-50 border border-amber-300 text-amber-900" style="text-decoration:none">
    <div class="font-extrabold text-xs inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg><span>Lanjutkan Stock Opname Gudang #{{ $sesiOpnameAktif->id }}</span></div>
    <div class="text-[11px] text-amber-700 mt-0.5">Terisi {{ $sesiOpnameAktif->terisi() }}/{{ $sesiOpnameAktif->total() }} varian • Tap untuk lanjut →</div>
</a>
@endif

<div class="grid grid-cols-2 gap-2.5 mb-3">
    <a href="/gudang/penerimaan?tab=menunggu" class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Perlu Cek QC</div>
        <div class="text-2xl font-black mt-0.5 {{ $menungguQC > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $menungguQC }}</div>
        <div class="text-[10px] text-slate-500">Baru & hitung ulang</div>
    </a>
    <a href="/gudang/stok?filter=ready_gudang" class="bg-emerald-50 rounded-2xl shadow-card p-3.5 border border-emerald-200 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-emerald-700">Ready Gudang</div>
        <div class="text-2xl font-black mt-0.5 text-emerald-800">{{ number_format($totalReadyGudang) }}</div>
        <div class="text-[10px] text-emerald-700">{{ $skuSiapRilis }} produk siap rilis</div>
    </a>
    <a href="/gudang/penerimaan?tab=menunggu_acc" class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Menunggu ACC</div>
        <div class="text-2xl font-black mt-0.5 {{ $menungguAcc > 0 ? 'text-amber-600' : 'text-slate-700' }}">{{ $menungguAcc }}</div>
        <div class="text-[10px] text-slate-500">Persetujuan Admin</div>
    </a>
    <a href="/gudang/stok?filter=kritis_katalog" class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 block" style="text-decoration:none">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Katalog Menipis</div>
        <div class="text-2xl font-black mt-0.5 text-sky-700">{{ $katalogMenipis }}</div>
        <div class="text-[10px] text-slate-500">Stok katalog ≤ 10</div>
    </a>
</div>

<div class="grid grid-cols-2 gap-2 mb-4">
    <a href="/gudang/stok-keluar" class="bg-white border border-slate-200 rounded-2xl p-3 flex items-center justify-center gap-1.5 text-xs font-extrabold text-slate-700" style="text-decoration:none"><svg class="w-4 h-4 text-amber-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M9 12h6"/></svg><span>Lapor Stok Keluar</span></a>
    <a href="/gudang/opname" class="bg-white border border-emerald-200 rounded-2xl p-3 flex items-center justify-center gap-1.5 text-xs font-extrabold text-emerald-800" style="text-decoration:none"><svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect width="8" height="4" x="8" y="3" rx="1"/><path d="m9 14 2 2 4-4"/></svg><span>Stock Opname</span></a>
</div>

<div class="bg-white rounded-3xl shadow-card p-4 border border-slate-100 mb-3">
    <div class="flex items-center justify-between mb-2">
        <b class="text-sm text-slate-900">Antrean Cek Kedatangan</b>
        <a href="/gudang/penerimaan" class="text-[11px] font-extrabold text-emerald-700" style="text-decoration:none">Semua →</a>
    </div>
    @forelse($antrean as $p)
    @php $isRecount = $p->status === 'hitung_ulang'; @endphp
    <a href="/gudang/penerimaan/{{ $p->id }}" class="block p-3 rounded-2xl {{ $isRecount ? 'bg-rose-50 border-rose-300' : 'bg-slate-50 border-slate-100' }} border mb-2" style="text-decoration:none">
        <div class="flex items-center justify-between gap-2">
            <b class="text-xs text-slate-900 truncate inline-flex items-center gap-1 flex-wrap"><span>{{ $p->no_surat_jalan }}</span> @if($isRecount)<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] border border-rose-200">HITUNG ULANG</span>@endif @if($p->blind_count)<span class="inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px]"><svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>BLIND</span>@endif</b>
            <span class="px-2 py-0.5 rounded-lg {{ $isRecount ? 'bg-rose-600' : 'bg-emerald-600' }} text-white text-[10px] font-extrabold shrink-0">{{ $isRecount ? 'Hitung Ulang' : 'Cek QC' }}</span>
        </div>
        <div class="text-[11px] text-slate-500 mt-0.5">{{ $p->supplier ?: 'Tanpa supplier' }} • @if($p->blind_count){{ $p->items_count }} jenis barang (Hitung Fisik)@else{{ $p->items_count }} item ({{ $p->items->sum('qty_klaim') }} pcs)@endif</div>
        @if($isRecount && $p->catatan_acc)<div class="text-[10px] text-rose-700 font-semibold mt-0.5">Admin: {{ $p->catatan_acc }}</div>@endif
        <div class="text-[10px] text-slate-400 mt-0.5">Dicatat: {{ $p->created_at->format('d M Y, H:i') }} WIB</div>
    </a>
    @empty
    <div class="text-center py-5 text-xs text-slate-500 flex items-center justify-center gap-1.5"><svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>Tidak ada antrean QC saat ini</span></div>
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

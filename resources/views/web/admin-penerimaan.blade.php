@extends('layouts.web-admin')
@section('title','Barang Masuk')
@section('content')
<div class="flex justify-between items-center flex-wrap gap-3">
<div>
    <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
        <span class="w-8 h-8 rounded-xl bg-purple-100 text-purple-900 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><circle cx="7" cy="18" r="2"/><path d="M15 18H9"/><circle cx="17" cy="18" r="2"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/></svg>
        </span>
        <span>Barang Masuk & ACC Kedatangan</span>
    </h1>
    <div class="text-xs text-slate-500 mt-0.5">Alur: Admin catat surat jalan → Gudang cek fisik (Blind Count) → Admin review & ACC → Masuk <b>Stok Gudang Ready</b> → Rilis katalog</div>
</div>
<a href="/admin/penerimaan/baru" class="bg-purple-900 hover:bg-purple-800 text-white font-bold py-2.5 px-5 rounded-2xl text-sm inline-flex items-center gap-1.5 transition" style="text-decoration:none">
    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg>
    <span>Catat Kedatangan</span>
</a>
</div>

{{-- PENCARIAN & FILTER TANGGAL --}}
@php
    $today = now()->format('Y-m-d');
    $week = now()->subDays(6)->format('Y-m-d');
    $monthStart = now()->startOfMonth()->format('Y-m-d');
@endphp
<form method="GET" action="/admin/penerimaan" class="bg-white rounded-3xl shadow-card p-4 border border-slate-100 mt-4 space-y-3">
    <input type="hidden" name="tab" value="{{ $tab ?? 'semua' }}">
    <div class="grid gap-2.5 md:grid-cols-12 items-end">
        <div class="md:col-span-5">
            <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Cari No. Surat Jalan / Supplier / Nama Barang</label>
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Ketik SJ, nama supplier, atau nama produk..." class="w-full border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold">
        </div>
        <div class="md:col-span-3">
            <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Dari Tanggal</label>
            <input type="date" name="dari" value="{{ $dari ?? '' }}" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
        </div>
        <div class="md:col-span-3">
            <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Sampai Tanggal</label>
            <input type="date" name="sampai" value="{{ $sampai ?? '' }}" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
        </div>
        <div class="md:col-span-1">
            <button type="submit" class="w-full py-2 px-3 rounded-xl bg-purple-900 hover:bg-purple-800 text-white font-extrabold text-xs cursor-pointer">Cari</button>
        </div>
    </div>
    <div class="flex items-center gap-1.5 flex-wrap text-[11px] font-bold">
        <span class="text-slate-400">Pintasan tanggal:</span>
        <a href="/admin/penerimaan?tab={{ $tab ?? 'semua' }}&q={{ urlencode($q ?? '') }}&dari={{ $today }}&sampai={{ $today }}" class="px-2.5 py-1 rounded-lg {{ ($dari ?? '')===$today && ($sampai ?? '')===$today ? 'bg-purple-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-purple-50' }}" style="text-decoration:none">Hari Ini</a>
        <a href="/admin/penerimaan?tab={{ $tab ?? 'semua' }}&q={{ urlencode($q ?? '') }}&dari={{ $week }}&sampai={{ $today }}" class="px-2.5 py-1 rounded-lg {{ ($dari ?? '')===$week && ($sampai ?? '')===$today ? 'bg-purple-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-purple-50' }}" style="text-decoration:none">7 Hari Terakhir</a>
        <a href="/admin/penerimaan?tab={{ $tab ?? 'semua' }}&q={{ urlencode($q ?? '') }}&dari={{ $monthStart }}&sampai={{ $today }}" class="px-2.5 py-1 rounded-lg {{ ($dari ?? '')===$monthStart && ($sampai ?? '')===$today ? 'bg-purple-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-purple-50' }}" style="text-decoration:none">Bulan Ini</a>
        @if(($q ?? '') !== '' || !empty($dari) || !empty($sampai))
            <a href="/admin/penerimaan?tab={{ $tab ?? 'semua' }}" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100" style="text-decoration:none">✕ Reset Filter</a>
        @endif
    </div>
</form>

{{-- TAB FILTER --}}
<div class="flex gap-2 flex-wrap mt-3">
    @php
        $tabs = [
            'semua' => ['Semua', $counts['semua'] ?? 0],
            'acc' => ['Menunggu ACC', $counts['acc'] ?? 0],
            'menunggu' => ['Antre Gudang', $counts['menunggu'] ?? 0],
            'klaim' => ['Ada Selisih', $counts['klaim'] ?? 0],
            'sesuai' => ['Selesai Aman', $counts['sesuai'] ?? 0],
        ];
    @endphp
    @foreach($tabs as $tk => [$tl, $tc])
    <a href="/admin/penerimaan?tab={{ $tk }}&q={{ urlencode($q ?? '') }}&dari={{ $dari ?? '' }}&sampai={{ $sampai ?? '' }}"
       class="px-4 py-2 rounded-2xl text-xs font-extrabold border transition {{ ($tab ?? 'semua') === $tk ? 'bg-purple-900 text-white border-purple-900 shadow-sm' : ($tk === 'acc' && $tc > 0 ? 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100' : 'bg-white text-slate-600 border-slate-200 hover:bg-purple-50') }}"
       style="text-decoration:none">
        {{ $tl }} <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ ($tab ?? 'semua') === $tk ? 'bg-white/20 text-white' : ($tk === 'acc' && $tc > 0 ? 'bg-amber-400 text-slate-950' : ($tk === 'klaim' && $tc > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700')) }}">{{ $tc }}</span>
    </a>
    @endforeach
</div>

<div class="hidden lg:block bg-white rounded-3xl shadow-card overflow-x-auto mt-3 border border-slate-100">
<table class="w-full text-sm lg:table">
<thead><tr class="text-left text-[11px] text-slate-400"><th class="px-4 py-3">Surat Jalan & Mode</th><th class="px-4 py-3">Supplier & PIC</th><th class="px-3 py-3 text-center">Item</th><th class="px-4 py-3">Tanggal & Jam (WIB)</th><th class="px-4 py-3">Status Kedatangan</th><th class="px-4 py-3">Hasil / Catatan</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
<tbody>
@foreach($list as $p)
@php $sm = $p->statusMeta(); $km = $p->klaimMeta(); @endphp
<tr class="border-t border-slate-100 {{ $p->menungguAcc() ? 'bg-amber-50/40' : '' }}">
<td class="px-4 py-3">
    <a href="/admin/penerimaan/{{ $p->id }}" class="font-extrabold text-purple-800 hover:underline block" style="text-decoration:none">{{ $p->no_surat_jalan }}</a>
    @if($p->blind_count)
        <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-md text-[9px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200"><svg class="w-2.5 h-2.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND COUNT</span></span>
    @endif
</td>
<td class="px-4 py-3 text-xs text-slate-600">
    <div class="font-bold text-slate-800">{{ $p->supplier ?: '-' }}</div>
    <div class="text-[11px] text-slate-500">PIC: <b>{{ $p->assignee->name ?? 'Semua Gudang' }}</b></div>
</td>
<td class="px-3 py-3 text-center font-bold text-xs">{{ $p->items_count }}</td>
<td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
    <div>Dicatat: <b class="text-slate-800">{{ $p->created_at->format('d M Y, H:i') }} WIB</b></div>
    <div class="text-[10px] text-slate-400">oleh {{ $p->user->name ?? '-' }}</div>
    @if($p->verifier)
        <div class="text-emerald-700 mt-0.5">QC: <b>{{ optional($p->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $p->verifier->name }})</div>
    @endif
    @if($p->approver && !$p->bisaDicekGudang())
        <div class="text-purple-700 mt-0.5">ACC: <b>{{ optional($p->approved_at)->format('d M Y, H:i') }} WIB</b> ({{ $p->approver->name }})</div>
    @endif
</td>
<td class="px-4 py-3"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full border {{ $sm['bg'] }}">{{ $sm['label'] }}</span></td>
<td class="px-4 py-3">
    @if($p->menungguAcc())
        @if($p->hasilQcAdaSelisih())
            <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full bg-rose-100 text-rose-800">QC: Ada Selisih / Rusak</span>
        @else
            <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800">QC: Cocok 100%</span>
        @endif
    @elseif($p->adaMasalah())
        <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $km['bg'] }}">{{ $km['label'] }}</span>
    @elseif($p->status === 'hitung_ulang' && $p->catatan_acc)
        <span class="text-[11px] text-rose-700 font-semibold">{{ \Illuminate\Support\Str::limit($p->catatan_acc, 45) }}</span>
    @else
        <span class="text-xs text-slate-300">—</span>
    @endif
</td>
<td class="px-4 py-3 text-right">
    <a href="/admin/penerimaan/{{ $p->id }}" class="inline-block px-3 py-1.5 rounded-xl text-xs font-extrabold {{ $p->menungguAcc() ? 'bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-sm' : ($p->adaMasalah() && $p->klaimAktif() ? 'bg-rose-600 text-white' : 'bg-purple-50 text-purple-800 hover:bg-purple-100') }}" style="text-decoration:none">
        {{ $p->menungguAcc() ? 'Periksa & ACC →' : ($p->adaMasalah() && $p->klaimAktif() ? 'Tindak Lanjut' : 'Detail') }}
    </a>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>

<div class="lg:hidden mt-3 space-y-2">
@foreach($list as $p)
@php $sm = $p->statusMeta(); $km = $p->klaimMeta(); @endphp
<a href="/admin/penerimaan/{{ $p->id }}" class="block bg-white rounded-3xl shadow-card p-4 text-sm border {{ $p->menungguAcc() ? 'border-amber-300 bg-amber-50/30' : 'border-slate-100' }}" style="text-decoration:none">
<div class="flex justify-between items-start gap-2">
    <div>
        <b class="text-slate-900">{{ $p->no_surat_jalan }}</b>
        @if($p->blind_count)<span class="ml-1 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-emerald-50 text-emerald-800"><svg class="w-2.5 h-2.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND</span></span>@endif
    </div>
    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
</div>
<div class="text-xs text-slate-500 mt-1">{{ $p->supplier ?: '-' }} • {{ $p->items_count }} item • PIC: {{ $p->assignee->name ?? 'Semua' }}</div>
<div class="text-[11px] text-slate-500 mt-0.5">Dicatat: <b>{{ $p->created_at->format('d M Y, H:i') }} WIB</b></div>
@if($p->verifier)<div class="text-[11px] text-emerald-700">QC: <b>{{ optional($p->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $p->verifier->name }})</div>@endif
@if($p->menungguAcc())
<div class="mt-2 flex items-center justify-between gap-2">
    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-lg {{ $p->hasilQcAdaSelisih() ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $p->hasilQcAdaSelisih() ? 'QC: Ada Selisih/Rusak' : 'QC: Cocok 100%' }}</span>
    <span class="text-xs font-extrabold text-amber-800">Periksa & ACC →</span>
</div>
@elseif($p->adaMasalah())
<div class="mt-1.5"><span class="text-[10px] font-extrabold px-2 py-0.5 rounded-lg {{ $km['bg'] }}">{{ $km['label'] }}</span></div>
@endif
</a>
@endforeach
</div>
@if($list->isEmpty())<div class="bg-white rounded-3xl p-8 text-center text-sm text-slate-400 mt-3 border border-dashed border-slate-200">Tidak ada catatan kedatangan untuk filter/tanggal ini.</div>@endif

<div class="mt-4">{{ $list->links() }}</div>
@endsection

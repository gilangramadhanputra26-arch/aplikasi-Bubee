@extends('layouts.admin')
@section('title','Barang Masuk')
@section('back', '/admin')
@section('content')
<h1 class="font-extrabold text-lg text-slate-900 flex items-center gap-2">
    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-900 flex items-center justify-center shrink-0">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
    </span>
    <span>Barang Masuk & ACC</span>
</h1>
<div class="text-xs text-slate-500 mb-2">Admin catat → Gudang cek fisik → Admin ACC → Stok Gudang Ready → Rilis katalog.</div>
<a href="/admin/penerimaan/baru" class="flex items-center justify-center gap-2 bg-purple-900 text-white font-bold py-3 rounded-2xl text-sm mb-2 shadow-sm hover:bg-purple-800 transition" style="text-decoration:none">
    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
    <span>Catat Kedatangan Baru</span>
</a>

{{-- CARI & FILTER TANGGAL --}}
@php $todayM = now()->format('Y-m-d'); $weekM = now()->subDays(6)->format('Y-m-d'); @endphp
<form method="GET" action="/admin/penerimaan" class="glass rounded-2xl p-3 mb-2 space-y-2 text-xs">
    <input type="hidden" name="tab" value="{{ $tab ?? 'semua' }}">
    <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari No. SJ / Supplier / Produk..." class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
    <div class="grid grid-cols-2 gap-1.5">
        <input type="date" name="dari" value="{{ $dari ?? '' }}" class="border border-slate-200 rounded-xl px-2 py-1.5 bg-white text-[11px]">
        <input type="date" name="sampai" value="{{ $sampai ?? '' }}" class="border border-slate-200 rounded-xl px-2 py-1.5 bg-white text-[11px]">
    </div>
    <div class="flex gap-1.5 items-center flex-wrap">
        <button type="submit" class="px-3 py-1.5 rounded-xl bg-purple-900 text-white font-extrabold">Filter</button>
        <a href="/admin/penerimaan?tab={{ $tab ?? 'semua' }}&dari={{ $todayM }}&sampai={{ $todayM }}" class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-600 font-bold" style="text-decoration:none">Hari Ini</a>
        <a href="/admin/penerimaan?tab={{ $tab ?? 'semua' }}&dari={{ $weekM }}&sampai={{ $todayM }}" class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-600 font-bold" style="text-decoration:none">7 Hari</a>
        @if(($q ?? '') !== '' || !empty($dari) || !empty($sampai))
            <a href="/admin/penerimaan?tab={{ $tab ?? 'semua' }}" class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 font-bold" style="text-decoration:none">Reset</a>
        @endif
    </div>
</form>

<div class="flex gap-1.5 overflow-x-auto pb-2 mb-2">
    @foreach(['semua'=>'Semua ('.($counts['semua']??0).')','acc'=>'Menunggu ACC ('.($counts['acc']??0).')','menunggu'=>'Antre Gudang ('.($counts['menunggu']??0).')','klaim'=>'Ada Selisih ('.($counts['klaim']??0).')','sesuai'=>'Aman ('.($counts['sesuai']??0).')'] as $tk => $tl)
        <a href="/admin/penerimaan?tab={{ $tk }}&q={{ urlencode($q ?? '') }}&dari={{ $dari ?? '' }}&sampai={{ $sampai ?? '' }}" class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-extrabold {{ ($tab ?? 'semua') === $tk ? 'bg-purple-900 text-white' : ($tk === 'acc' && ($counts['acc']??0) > 0 ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600') }}" style="text-decoration:none">{{ $tl }}</a>
    @endforeach
</div>

@foreach($list as $p)
@php $sm = $p->statusMeta(); $km = $p->klaimMeta(); @endphp
<a href="/admin/penerimaan/{{ $p->id }}" class="block glass rounded-3xl shadow-card p-4 mb-2 text-sm {{ $p->menungguAcc() ? 'border-amber-300 bg-amber-50/40' : '' }}" style="text-decoration:none">
<div class="flex justify-between items-start gap-2">
    <div><b class="text-slate-900">{{ $p->no_surat_jalan }}</b> @if($p->blind_count)<span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-emerald-50 text-emerald-800"><svg class="w-2.5 h-2.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND</span></span>@endif</div>
    <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full border shrink-0 {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
</div>
<div class="text-xs text-slate-500 mt-0.5">{{ $p->supplier ?: '-' }} • {{ $p->items_count }} item • PIC: {{ $p->assignee->name ?? 'Semua' }}</div>
<div class="text-[11px] text-slate-500 mt-0.5">Dicatat: <b>{{ $p->created_at->format('d M Y, H:i') }} WIB</b></div>
@if($p->verifier)<div class="text-[11px] text-emerald-700">QC: <b>{{ optional($p->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $p->verifier->name }})</div>@endif
@if($p->approver && !$p->bisaDicekGudang())<div class="text-[11px] text-purple-700">ACC: <b>{{ optional($p->approved_at)->format('d M Y, H:i') }} WIB</b> ({{ $p->approver->name }})</div>@endif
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
@if($list->isEmpty())<div class="glass rounded-3xl p-6 text-center text-xs text-slate-400">Tidak ada catatan kedatangan untuk filter/tanggal ini.</div>@endif

<div class="mt-3">{{ $list->links() }}</div>
@endsection

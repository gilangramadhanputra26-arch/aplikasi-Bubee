@extends('layouts.gudang')
@section('title','Cek Kedatangan (QC)')
@section('content')

<h1 class="font-extrabold text-lg text-slate-900 mb-1">Cek Kedatangan (QC)</h1>
<p class="text-[11px] text-slate-500 mb-2">Periksa fisik barang yang dicatat Admin. Wajib foto bukti jika ada rusak/salah.</p>

@php $todayM = now()->format('Y-m-d'); $weekM = now()->subDays(6)->format('Y-m-d'); @endphp
<form method="GET" action="/gudang/penerimaan" class="bg-white rounded-2xl shadow-card p-3 border border-slate-100 mb-3 space-y-2 text-xs">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari No. SJ / Supplier / Produk..." class="w-full border border-slate-200 rounded-xl px-3 py-2">
    <div class="grid grid-cols-2 gap-1.5">
        <input type="date" name="dari" value="{{ $dari ?? '' }}" class="border border-slate-200 rounded-xl px-2 py-1.5 text-[11px]">
        <input type="date" name="sampai" value="{{ $sampai ?? '' }}" class="border border-slate-200 rounded-xl px-2 py-1.5 text-[11px]">
    </div>
    <div class="flex gap-1.5 flex-wrap items-center">
        <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-700 text-white font-extrabold">Filter</button>
        <a href="/gudang/penerimaan?tab={{ $tab }}&dari={{ $todayM }}&sampai={{ $todayM }}" class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-600 font-bold" style="text-decoration:none">Hari Ini</a>
        <a href="/gudang/penerimaan?tab={{ $tab }}&dari={{ $weekM }}&sampai={{ $todayM }}" class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-600 font-bold" style="text-decoration:none">7 Hari</a>
        @if(($q ?? '') !== '' || !empty($dari) || !empty($sampai))
            <a href="/gudang/penerimaan?tab={{ $tab }}" class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 font-bold" style="text-decoration:none">Reset</a>
        @endif
    </div>
</form>

<div class="flex gap-1.5 overflow-x-auto pb-2 mb-3">
    @foreach(['menunggu'=>'Antrean ('.$counts['menunggu'].')','bermasalah'=>'Masalah ('.$counts['bermasalah'].')','sesuai'=>'Sesuai ('.$counts['sesuai'].')','semua'=>'Semua ('.$counts['semua'].')'] as $k => $lbl)
    <a href="/gudang/penerimaan?tab={{ $k }}&q={{ urlencode($q ?? '') }}&dari={{ $dari ?? '' }}&sampai={{ $sampai ?? '' }}" class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-extrabold {{ $tab === $k ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600' }}" style="text-decoration:none">{{ $lbl }}</a>
    @endforeach
</div>

<div class="space-y-2.5">
    @forelse($list as $p)
    @php $sm = $p->statusMeta(); $km = $p->klaimMeta(); @endphp
    <a href="/gudang/penerimaan/{{ $p->id }}" class="block bg-white rounded-2xl shadow-card p-3.5 border border-slate-100" style="text-decoration:none">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="font-extrabold text-sm text-slate-900">{{ $p->no_surat_jalan }} @if($p->blind_count)<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 text-[9px] border border-emerald-200">🔒 BLIND</span>@endif</div>
                <div class="text-xs text-slate-500">{{ $p->supplier ?: 'Tanpa supplier' }} • {{ $p->items_count }} jenis • PIC: {{ $p->assignee->name ?? 'Semua' }}</div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
        </div>
        @if($p->adaMasalah())
        <div class="mt-2">
            <span class="inline-block px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $km['bg'] }}">Klaim: {{ $km['label'] }}</span>
        </div>
        @endif
        <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span>🕒 {{ $p->created_at->format('d M Y, H:i') }} WIB</span>
            <span class="font-extrabold text-emerald-700">{{ $p->status === 'dicatat' ? 'Mulai Cek QC →' : 'Lihat Detail →' }}</span>
        </div>
    </a>
    @empty
    <div class="bg-white rounded-2xl p-8 text-center text-xs text-slate-400 border border-dashed border-slate-200">
        Tidak ada surat jalan di filter/tanggal ini.
    </div>
    @endforelse
</div>

@if($list->hasPages())
<div class="mt-3">{{ $list->links() }}</div>
@endif
@endsection

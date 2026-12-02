@extends('layouts.web-gudang')
@section('title','Cek Kedatangan (QC)')
@section('content')

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            </span>
            <span>Cek Kedatangan Barang (QC Gudang)</span>
        </h1>
        <p class="text-xs text-slate-500 mt-1">Surat jalan dicatat Admin. Hitung fisik dengan teliti, wajib lampirkan foto bukti bila ada rusak/salah. Hasil QC dikirim ke Admin untuk di-ACC sebelum masuk Stok Gudang Ready.</p>
    </div>
</div>

{{-- PENCARIAN & FILTER TANGGAL --}}
@php
    $today = now()->format('Y-m-d');
    $week = now()->subDays(6)->format('Y-m-d');
    $monthStart = now()->startOfMonth()->format('Y-m-d');
@endphp
<form method="GET" action="/gudang/penerimaan" class="bg-white rounded-3xl shadow-card p-4 border border-slate-100 mb-4 space-y-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="grid gap-2.5 md:grid-cols-12 items-end">
        <div class="md:col-span-5">
            <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Cari No. Surat Jalan / Supplier / Nama Barang</label>
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Ketik SJ, supplier, atau nama produk..." class="w-full border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold">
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
            <button type="submit" class="w-full py-2 px-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold text-xs cursor-pointer">Cari</button>
        </div>
    </div>
    <div class="flex items-center gap-1.5 flex-wrap text-[11px] font-bold">
        <span class="text-slate-400">Pintasan tanggal:</span>
        <a href="/gudang/penerimaan?tab={{ $tab }}&q={{ urlencode($q ?? '') }}&dari={{ $today }}&sampai={{ $today }}" class="px-2.5 py-1 rounded-lg {{ ($dari ?? '')===$today && ($sampai ?? '')===$today ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-emerald-50' }}" style="text-decoration:none">Hari Ini</a>
        <a href="/gudang/penerimaan?tab={{ $tab }}&q={{ urlencode($q ?? '') }}&dari={{ $week }}&sampai={{ $today }}" class="px-2.5 py-1 rounded-lg {{ ($dari ?? '')===$week && ($sampai ?? '')===$today ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-emerald-50' }}" style="text-decoration:none">7 Hari Terakhir</a>
        <a href="/gudang/penerimaan?tab={{ $tab }}&q={{ urlencode($q ?? '') }}&dari={{ $monthStart }}&sampai={{ $today }}" class="px-2.5 py-1 rounded-lg {{ ($dari ?? '')===$monthStart && ($sampai ?? '')===$today ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-emerald-50' }}" style="text-decoration:none">Bulan Ini</a>
        @if(($q ?? '') !== '' || !empty($dari) || !empty($sampai))
            <a href="/gudang/penerimaan?tab={{ $tab }}" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100" style="text-decoration:none">✕ Reset Filter</a>
        @endif
    </div>
</form>

{{-- TAB STATUS --}}
<div class="flex gap-2 flex-wrap mb-4">
    @php
        $tabs = [
            'menunggu' => ['Perlu Dicek', $counts['menunggu']],
            'menunggu_acc' => ['Menunggu ACC Admin', $counts['menunggu_acc']],
            'selesai' => ['Disetujui Admin', $counts['selesai']],
            'semua' => ['Semua', $counts['semua']],
        ];
    @endphp
    @foreach($tabs as $key => [$label, $cnt])
    <a href="/gudang/penerimaan?tab={{ $key }}&q={{ urlencode($q ?? '') }}&dari={{ $dari ?? '' }}&sampai={{ $sampai ?? '' }}"
       class="px-4 py-2 rounded-2xl text-xs font-extrabold transition border {{ $tab === $key ? 'bg-emerald-700 text-white border-emerald-700 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-emerald-50' }}"
       style="text-decoration:none">
        {{ $label }} <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $tab === $key ? 'bg-white/20 text-white' : ($key === 'menunggu_acc' && $cnt > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">{{ $cnt }}</span>
    </a>
    @endforeach
</div>

<div class="bg-white rounded-3xl shadow-card overflow-x-auto border border-slate-100">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
                <th class="px-4 py-3">No. Surat Jalan</th>
                <th class="px-4 py-3">Supplier & PIC</th>
                <th class="px-3 py-3 text-center">Jenis Item</th>
                <th class="px-4 py-3">Status QC</th>
                <th class="px-4 py-3">Tanggal & Jam (WIB)</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($list as $p)
            @php
                $sm = $p->statusMeta();
                $isRecount = $p->status === 'hitung_ulang';
            @endphp
            <tr class="{{ $isRecount ? 'bg-rose-50/40' : '' }}">
                <td class="px-4 py-3">
                    <div class="font-extrabold text-slate-900">{{ $p->no_surat_jalan }}</div>
                    @if($p->blind_count)
                        <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded text-[9px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200"><svg class="w-2.5 h-2.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND COUNT</span></span>
                    @endif
                </td>
                <td class="px-4 py-3 text-xs text-slate-600">
                    <div class="font-bold text-slate-800">{{ $p->supplier ?: '-' }}</div>
                    <div class="text-[11px] text-slate-500">PIC: <b>{{ $p->assignee->name ?? 'Semua Gudang' }}</b></div>
                </td>
                <td class="px-3 py-3 text-center font-bold text-xs">{{ $p->items_count }} jenis</td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-extrabold border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
                    @if($p->menungguAcc())
                        @if($p->hasilQcAdaSelisih())
                            <div class="mt-1"><span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">Hasil QC: Ada Selisih / Rusak</span></div>
                        @else
                            <div class="mt-1"><span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">Hasil QC: Cocok 100%</span></div>
                        @endif
                    @elseif($isRecount && $p->catatan_acc)
                        <div class="mt-1 text-[11px] text-rose-700 font-semibold max-w-xs truncate" title="{{ $p->catatan_acc }}">Admin: {{ $p->catatan_acc }}</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                    <div>Dicatat: <b class="text-slate-800">{{ $p->created_at->format('d M Y, H:i') }} WIB</b></div>
                    <div class="text-[10px] text-slate-400">oleh {{ $p->user->name ?? 'Admin' }}</div>
                    @if($p->verifier)
                        <div class="text-emerald-700 mt-0.5">QC: <b>{{ optional($p->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $p->verifier->name }})</div>
                    @endif
                    @if($p->approver && !$p->bisaDicekGudang())
                        <div class="text-purple-700 mt-0.5">ACC: <b>{{ optional($p->approved_at)->format('d M Y, H:i') }} WIB</b> ({{ $p->approver->name }})</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="/gudang/penerimaan/{{ $p->id }}"
                       class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-extrabold {{ $isRecount ? 'bg-rose-600 text-white hover:bg-rose-700' : ($p->status === 'dicatat' ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-slate-100 text-slate-700 hover:bg-slate-200') }}"
                       style="text-decoration:none">
                        {{ $isRecount ? 'Hitung Ulang →' : ($p->status === 'dicatat' ? 'Periksa Fisik (QC) →' : 'Lihat Detail') }}
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-400">
                    Tidak ada data surat jalan pada filter/tanggal ini.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($list->hasPages())
<div class="mt-4">{{ $list->links() }}</div>
@endif
@endsection

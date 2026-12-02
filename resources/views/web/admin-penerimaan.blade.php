@extends('layouts.web-admin')
@section('title','Barang Masuk')
@section('content')
<div class="flex justify-between items-center flex-wrap gap-3">
<div>
    <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
        <span class="w-8 h-8 rounded-xl bg-purple-100 text-purple-900 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><circle cx="7" cy="18" r="2"/><path d="M15 18H9"/><circle cx="17" cy="18" r="2"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/></svg>
        </span>
        <span>Barang Masuk & Klaim Supplier</span>
    </h1>
    <div class="text-xs text-slate-500 mt-0.5">Tahap 1: Admin catat surat jalan → Tahap 2: Tim Gudang cek fisik (QC) → Lolos masuk <b>Stok Gudang Ready</b></div>
</div>
<a href="/admin/penerimaan/baru" class="bg-purple-900 hover:bg-purple-800 text-white font-bold py-2.5 px-5 rounded-2xl text-sm inline-flex items-center gap-1.5 transition" style="text-decoration:none">
    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg>
    <span>Catat Kedatangan</span>
</a>
</div>

{{-- TAB FILTER --}}
<div class="flex gap-2 flex-wrap mt-4">
    @php
        $tabs = [
            'semua' => ['Semua', $counts['semua'] ?? 0],
            'menunggu' => ['Menunggu Cek Gudang', $counts['menunggu'] ?? 0],
            'klaim' => ['Bermasalah / Klaim', $counts['klaim'] ?? 0],
            'sesuai' => ['Sesuai (Lolos)', $counts['sesuai'] ?? 0],
        ];
    @endphp
    @foreach($tabs as $tk => [$tl, $tc])
    <a href="/admin/penerimaan?tab={{ $tk }}"
       class="px-4 py-2 rounded-2xl text-xs font-extrabold border transition {{ ($tab ?? 'semua') === $tk ? 'bg-purple-900 text-white border-purple-900 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-purple-50' }}"
       style="text-decoration:none">
        {{ $tl }} <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ ($tab ?? 'semua') === $tk ? 'bg-white/20 text-white' : ($tk === 'klaim' && $tc > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700') }}">{{ $tc }}</span>
    </a>
    @endforeach
</div>

<div class="hidden lg:block bg-white rounded-3xl shadow-card overflow-x-auto mt-3 border border-slate-100">
<table class="w-full text-sm lg:table">
<thead><tr class="text-left text-[11px] text-slate-400"><th class="px-4 py-3">Surat Jalan</th><th class="px-4 py-3">Supplier</th><th class="px-4 py-3 text-center">Item</th><th class="px-4 py-3">Dicatat / QC</th><th class="px-4 py-3">Status QC</th><th class="px-4 py-3">Status Klaim</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
<tbody>
@foreach($list as $p)
@php $sm = $p->statusMeta(); $km = $p->klaimMeta(); @endphp
<tr class="border-t border-slate-100">
<td class="px-4 py-3 font-extrabold"><a href="/admin/penerimaan/{{ $p->id }}" class="text-purple-800 hover:underline" style="text-decoration:none">{{ $p->no_surat_jalan }}</a></td>
<td class="px-4 py-3 text-xs text-slate-600">{{ $p->supplier ?: '-' }}</td>
<td class="px-4 py-3 text-center font-bold text-xs">{{ $p->items_count }}</td>
<td class="px-4 py-3 text-xs text-slate-500">
    <div>Admin: <b>{{ $p->user->name ?? '-' }}</b> ({{ $p->created_at->format('d M H:i') }})</div>
    @if($p->verifier)<div class="text-emerald-700">QC: <b>{{ $p->verifier->name }}</b> ({{ optional($p->verified_at)->format('d M H:i') }})</div>@endif
</td>
<td class="px-4 py-3"><span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full border {{ $sm['bg'] }}">{{ $sm['label'] }}</span></td>
<td class="px-4 py-3">
    @if($p->adaMasalah())
        <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full {{ $km['bg'] }}">{{ $km['label'] }}</span>
    @else
        <span class="text-xs text-slate-300">—</span>
    @endif
</td>
<td class="px-4 py-3 text-right">
    <a href="/admin/penerimaan/{{ $p->id }}" class="inline-block px-3 py-1.5 rounded-xl text-xs font-extrabold {{ $p->adaMasalah() && $p->klaimAktif() ? 'bg-rose-600 text-white' : 'bg-purple-50 text-purple-800 hover:bg-purple-100' }}" style="text-decoration:none">
        {{ $p->adaMasalah() && $p->klaimAktif() ? 'Tindak Lanjut Klaim' : 'Detail' }}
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
<a href="/admin/penerimaan/{{ $p->id }}" class="block bg-white rounded-3xl shadow-card p-4 text-sm border border-slate-100" style="text-decoration:none">
<div class="flex justify-between items-start gap-2">
    <b class="text-slate-900">{{ $p->no_surat_jalan }}</b>
    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
</div>
<div class="text-xs text-slate-500 mt-1">{{ $p->supplier ?: '-' }} • {{ $p->items_count }} item • {{ $p->created_at->format('d M H:i') }}</div>
@if($p->adaMasalah())
<div class="mt-1.5"><span class="text-[10px] font-extrabold px-2 py-0.5 rounded-lg {{ $km['bg'] }}">Klaim: {{ $km['label'] }}</span></div>
@endif
</a>
@endforeach
</div>
@if($list->isEmpty())<div class="bg-white rounded-3xl p-8 text-center text-sm text-slate-400 mt-3 border border-dashed border-slate-200">Tidak ada catatan kedatangan pada tab ini.</div>@endif

<div class="mt-4">{{ $list->links() }}</div>
@endsection

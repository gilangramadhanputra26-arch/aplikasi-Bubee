@extends('layouts.web-gudang')
@section('title','Riwayat Mutasi Stok')
@section('content')

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h13"/><path d="M14 3.5 17.5 7 14 10.5"/><path d="M20 17H7"/><path d="M10 13.5 6.5 17 10 20.5"/></svg>
            </span>
            <span>Riwayat Mutasi Stok (Read-Only)</span>
        </h1>
        <p class="text-xs text-slate-500 mt-1">Catatan lengkap setiap perubahan pada <b>Stok Gudang Ready</b> maupun <b>Stok Katalog Pembeli</b>.</p>
    </div>
</div>

<form method="GET" action="/gudang/mutasi" class="bg-white rounded-2xl shadow-card p-3 border border-slate-100 mb-4 flex items-center gap-2 flex-wrap">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama produk atau keterangan mutasi..." class="flex-1 min-w-[200px] border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold">
    <div class="flex gap-1.5">
        @foreach(['gudang'=>'Stok Gudang','katalog'=>'Stok Katalog','semua'=>'Semua Kantong'] as $sk => $sl)
            <button type="submit" name="sumber" value="{{ $sk }}" class="px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer {{ $sumber === $sk ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $sl }}</button>
        @endforeach
    </div>
</form>

<div class="bg-white rounded-3xl shadow-card overflow-x-auto border border-slate-100">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
                <th class="px-4 py-3">Waktu</th>
                <th class="px-4 py-3">Kantong</th>
                <th class="px-4 py-3">Barang & Varian</th>
                <th class="px-3 py-3 text-center">Perubahan</th>
                <th class="px-3 py-3 text-center">Stok</th>
                <th class="px-4 py-3">Keterangan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($mutasi as $m)
            <tr>
                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $m->created_at->format('d M Y, H:i') }} WIB</td>
                <td class="px-4 py-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ ($m->sumber_stok ?? 'katalog') === 'gudang' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800' }}">
                        {{ ($m->sumber_stok ?? 'katalog') === 'gudang' ? 'GUDANG' : 'KATALOG' }}
                    </span>
                </td>
                <td class="px-4 py-3 text-xs">
                    <div class="font-bold text-slate-900">{{ $m->product->nama ?? 'Produk' }}</div>
                    @if($m->variant)<div class="text-[11px] text-slate-500">{{ $m->variant->label() }}</div>@endif
                </td>
                <td class="px-3 py-3 text-center">
                    <span class="px-2.5 py-1 rounded-xl text-xs font-black {{ $m->tipe === 'masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                        {{ $m->tipe === 'masuk' ? '+' : '−' }}{{ $m->qty }}
                    </span>
                </td>
                <td class="px-3 py-3 text-center text-xs font-mono text-slate-600 whitespace-nowrap">{{ $m->stok_sebelum }} → <b>{{ $m->stok_sesudah }}</b></td>
                <td class="px-4 py-3 text-xs text-slate-600">
                    {{ $m->keterangan }}
                    @if($m->foto_bukti)
                        <a href="/storage/{{ $m->foto_bukti }}" target="_blank" class="ml-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 font-extrabold text-[10px]" style="text-decoration:none"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Bukti</span></a>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">Belum ada data mutasi untuk filter ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($mutasi->hasPages())
<div class="mt-4">{{ $mutasi->links() }}</div>
@endif
@endsection

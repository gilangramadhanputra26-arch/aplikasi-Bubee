@extends('layouts.gudang')
@section('title','Riwayat Mutasi')
@section('content')

<h1 class="font-extrabold text-lg text-slate-900 mb-2">Riwayat Mutasi Stok</h1>

<form method="GET" action="/gudang/mutasi" class="mb-3 space-y-2">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama produk / keterangan..." class="w-full border border-slate-200 rounded-2xl px-3.5 py-2 text-xs bg-white">
    <div class="flex gap-1.5">
        @foreach(['gudang'=>'Gudang','katalog'=>'Katalog','semua'=>'Semua'] as $sk => $sl)
            <button type="submit" name="sumber" value="{{ $sk }}" class="flex-1 py-1.5 rounded-xl text-xs font-extrabold {{ $sumber === $sk ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $sl }}</button>
        @endforeach
    </div>
</form>

<div class="space-y-2">
    @forelse($mutasi as $m)
    <div class="bg-white rounded-2xl shadow-card p-3 border border-slate-100 text-xs">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase mr-1 {{ ($m->sumber_stok ?? 'katalog') === 'gudang' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800' }}">
                    {{ ($m->sumber_stok ?? 'katalog') === 'gudang' ? 'GUDANG' : 'KATALOG' }}
                </span>
                <b class="text-slate-900">{{ $m->product->nama ?? 'Produk' }}</b>
                @if($m->variant)<span class="text-slate-400">({{ $m->variant->label() }})</span>@endif
            </div>
            <span class="shrink-0 px-2 py-0.5 rounded-lg font-black {{ $m->tipe === 'masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">{{ $m->tipe === 'masuk' ? '+' : '−' }}{{ $m->qty }}</span>
        </div>
        <div class="text-[11px] text-slate-600 mt-1">{{ $m->keterangan }} @if($m->foto_bukti)<a href="/storage/{{ $m->foto_bukti }}" target="_blank" class="ml-1 inline-flex items-center gap-1 text-amber-700 font-extrabold underline"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Bukti</span></a>@endif</div>
        <div class="text-[10px] text-slate-400 mt-1 flex justify-between">
            <span>{{ $m->created_at->format('d M Y, H:i') }} WIB</span>
            <span>{{ $m->stok_sebelum }} → <b>{{ $m->stok_sesudah }}</b></span>
        </div>
    </div>
    @empty
    <div class="bg-white rounded-2xl p-8 text-center text-xs text-slate-400">Belum ada riwayat mutasi.</div>
    @endforelse
</div>

@if($mutasi->hasPages())
<div class="mt-3">{{ $mutasi->links() }}</div>
@endif
@endsection

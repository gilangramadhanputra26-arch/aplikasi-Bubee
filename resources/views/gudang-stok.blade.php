@extends('layouts.gudang')
@section('title','Stok Gudang Ready')
@section('content')

<h1 class="font-extrabold text-lg text-slate-900 mb-2">Stok Gudang Ready</h1>

<div class="grid grid-cols-2 gap-2 mb-3">
    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3">
        <div class="text-[10px] font-extrabold uppercase text-emerald-700">Ready Gudang</div>
        <div class="text-xl font-black text-emerald-900">{{ number_format($ringkas['total_gudang']) }} pcs</div>
    </div>
    <div class="bg-white border border-slate-100 shadow-card rounded-2xl p-3">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Stok Katalog</div>
        <div class="text-xl font-black text-purple-900">{{ number_format($ringkas['total_katalog']) }} pcs</div>
    </div>
</div>

<form method="GET" action="/gudang/stok" class="mb-3 space-y-2">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama produk / SKU..." class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs bg-white">
    <div class="flex gap-1.5 overflow-x-auto pb-1">
        @foreach(['semua'=>'Semua','ready_gudang'=>'Ready Gudang','kosong_gudang'=>'Gudang 0','kritis_katalog'=>'Katalog ≤10'] as $fk => $fl)
            <button type="submit" name="filter" value="{{ $fk }}" class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-extrabold {{ $filter === $fk ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $fl }}</button>
        @endforeach
    </div>
</form>

<div class="space-y-2.5">
    @forelse($products as $p)
    <div class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100">
        <div class="flex items-start justify-between gap-2 mb-2">
            <div>
                <div class="font-extrabold text-xs text-slate-900">{{ $p->nama }}</div>
                <div class="text-[10px] text-slate-400">{{ $p->kategori ?: 'Umum' }} • {{ $p->is_active ? 'Tayang' : 'Draft' }}</div>
            </div>
            <div class="flex gap-1 shrink-0 text-[10px] font-extrabold">
                <span class="px-2 py-1 rounded-lg bg-emerald-100 text-emerald-800">Gdg {{ $p->stok_gudang }}</span>
                <span class="px-2 py-1 rounded-lg bg-purple-100 text-purple-800">Kat {{ $p->stok }}</span>
            </div>
        </div>
        <div class="space-y-1">
            @foreach($p->variants as $v)
            <div class="flex items-center justify-between text-[11px] px-2.5 py-1.5 rounded-xl bg-slate-50">
                <span class="font-semibold text-slate-700 truncate">{{ $v->label() }}</span>
                <span class="shrink-0 font-bold"><span class="text-emerald-700">G:{{ $v->stok_gudang }}</span> <span class="text-slate-300">|</span> <span class="text-purple-700">K:{{ $v->stok }}</span></span>
            </div>
            @endforeach
        </div>
    </div>
    @empty
    <div class="bg-white rounded-2xl p-8 text-center text-xs text-slate-400">Tidak ada produk cocok.</div>
    @endforelse
</div>

@if($products->hasPages())
<div class="mt-3">{{ $products->links() }}</div>
@endif
@endsection

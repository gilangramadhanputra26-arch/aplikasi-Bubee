@extends('layouts.web-gudang')
@section('title','Stok Gudang Ready')
@section('content')

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>
            </span>
            <span>Stok Gudang Ready (Read-Only)</span>
        </h1>
        <p class="text-xs text-slate-500 mt-1">Menampilkan stok fisik gudang hasil QC vs stok katalog aktif. Hanya Admin yang dapat merilis stok gudang ke katalog pembeli.</p>
    </div>
    <div class="flex gap-2">
        <a href="/gudang/opname" class="px-4 py-2 rounded-2xl text-xs font-extrabold bg-emerald-700 text-white" style="text-decoration:none">Stock Opname Gudang</a>
        <a href="/gudang/stok-keluar" class="px-4 py-2 rounded-2xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50" style="text-decoration:none">Lapor Stok Keluar</a>
    </div>
</div>

{{-- RINGKASAN --}}
<div class="grid gap-3 sm:grid-cols-4 mb-4">
    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4">
        <div class="text-[10px] font-extrabold uppercase text-emerald-700">Total Ready Gudang</div>
        <div class="text-2xl font-black text-emerald-900">{{ number_format($ringkas['total_gudang']) }} <span class="text-xs font-bold">pcs</span></div>
    </div>
    <div class="bg-white border border-slate-100 shadow-card rounded-2xl p-4">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Produk Punya Ready Gudang</div>
        <div class="text-2xl font-black text-slate-900">{{ $ringkas['sku_ready'] }} <span class="text-xs font-bold text-slate-400">produk</span></div>
    </div>
    <div class="bg-white border border-slate-100 shadow-card rounded-2xl p-4">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Stok Tayang Katalog</div>
        <div class="text-2xl font-black text-purple-900">{{ number_format($ringkas['total_katalog']) }} <span class="text-xs font-bold text-slate-400">pcs</span></div>
    </div>
    <div class="bg-white border border-slate-100 shadow-card rounded-2xl p-4">
        <div class="text-[10px] font-extrabold uppercase text-slate-400">Katalog Menipis (≤10)</div>
        <div class="text-2xl font-black text-amber-600">{{ $ringkas['kritis_katalog'] }} <span class="text-xs font-bold text-slate-400">produk</span></div>
    </div>
</div>

{{-- FILTER & CARI --}}
<form method="GET" action="/gudang/stok" class="bg-white rounded-2xl shadow-card p-3 border border-slate-100 mb-4 flex items-center gap-2 flex-wrap">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama barang, kategori, atau SKU varian..." class="flex-1 min-w-[200px] border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold">
    <div class="flex gap-1.5 flex-wrap">
        @foreach(['semua'=>'Semua','ready_gudang'=>'Ada di Gudang','kosong_gudang'=>'Gudang 0','kritis_katalog'=>'Katalog Menipis'] as $fk => $fl)
            <button type="submit" name="filter" value="{{ $fk }}" class="px-3 py-2 rounded-xl text-xs font-extrabold cursor-pointer {{ $filter === $fk ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $fl }}</button>
        @endforeach
    </div>
</form>

<div class="space-y-3">
    @forelse($products as $p)
    <div class="bg-white rounded-3xl shadow-card p-4 border border-slate-100">
        <div class="flex items-center justify-between flex-wrap gap-3 pb-3 mb-3 border-b border-slate-100">
            <div class="flex items-center gap-3">
                @if($p->foto)
                    <img src="/storage/{{ $p->foto }}" alt="{{ $p->nama }}" class="w-12 h-12 rounded-2xl object-cover border border-slate-100">
                @else
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-100"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg></div>
                @endif
                <div>
                    <div class="font-extrabold text-sm text-slate-900">{{ $p->nama }}</div>
                    <div class="text-[11px] text-slate-500 flex items-center gap-2 mt-0.5">
                        <span class="bg-slate-100 px-2 py-0.5 rounded-lg font-bold">{{ $p->kategori ?: 'Umum' }}</span>
                        <span class="px-2 py-0.5 rounded-lg font-bold {{ $p->is_active ? 'bg-purple-50 text-purple-800' : 'bg-amber-50 text-amber-800' }}">
                            {{ $p->is_active ? 'Katalog: TAYANG' : 'Katalog: DRAFT / NONAKTIF' }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right px-3 py-1.5 rounded-2xl bg-emerald-50 border border-emerald-200">
                    <div class="text-[10px] font-extrabold uppercase text-emerald-700">Ready Gudang</div>
                    <div class="text-base font-black text-emerald-900">{{ $p->stok_gudang }} pcs</div>
                </div>
                <div class="text-right px-3 py-1.5 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] font-extrabold uppercase text-slate-400">Stok Katalog</div>
                    <div class="text-base font-black text-slate-800">{{ $p->stok }} pcs</div>
                </div>
            </div>
        </div>

        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($p->variants as $v)
            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                <div class="min-w-0">
                    <div class="font-bold text-slate-800 truncate">{{ $v->label() }}</div>
                    <div class="text-[10px] font-mono text-slate-400">{{ $v->sku }}</div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <span class="px-2 py-0.5 rounded-lg font-extrabold {{ $v->stok_gudang > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-500' }}">Gdg: {{ $v->stok_gudang }}</span>
                    <span class="px-2 py-0.5 rounded-lg font-bold bg-purple-100 text-purple-800">Kat: {{ $v->stok }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @empty
    <div class="bg-white rounded-3xl p-12 text-center text-sm text-slate-400 border border-dashed border-slate-200">
        Tidak ada produk yang cocok dengan filter ini.
    </div>
    @endforelse
</div>

@if($products->hasPages())
<div class="mt-4">{{ $products->links() }}</div>
@endif
@endsection

@extends('layouts.gudang')
@section('title','Review Opname #'.$sesi->id)
@section('back','/gudang/opname/'.$sesi->id)
@section('content')

<h1 class="font-extrabold text-lg text-slate-900">Review Opname #{{ $sesi->id }}</h1>
<div class="text-xs text-slate-500 mb-3">{{ $beda->count() }} selisih • {{ $kosong }} belum dihitung</div>

@if($kosong > 0)
<div class="rounded-2xl p-3 bg-amber-50 border border-amber-200 text-xs text-amber-800 mb-3">
    Ada {{ $kosong }} varian belum dihitung. <a href="/gudang/opname/{{ $sesi->id }}?belum=1" class="font-extrabold underline">Hitung →</a>
</div>
@endif

<form method="POST" action="/gudang/opname/{{ $sesi->id }}/sahkan" enctype="multipart/form-data" class="space-y-2.5" onsubmit="return confirm('Sahkan opname stok gudang?')">
    @csrf
    @foreach($beda as $it)
    @php $d = $it->selisih(); @endphp
    <div class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 text-xs">
        <div class="flex justify-between gap-2">
            <b>{{ $it->variant->product->nama ?? 'Produk' }} ({{ $it->variant->label() }})</b>
            <b class="{{ $d > 0 ? 'text-sky-700' : 'text-rose-600' }}">{{ $d > 0 ? '+'.$d : $d }}</b>
        </div>
        <div class="text-[11px] text-slate-500">Gudang {{ $it->snapshot }} → Fisik {{ $it->fisik }}</div>
        @if($it->besar())
        <div class="mt-2 p-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800">
            <b>Selisih besar — wajib foto rak:</b>
            <input type="file" name="foto[{{ $it->variant_id }}]" accept="image/*" class="w-full text-[11px] mt-1">
        </div>
        @endif
    </div>
    @endforeach

    @if($beda->isEmpty() && $kosong === 0)
    <div class="bg-white rounded-2xl p-5 text-center text-xs font-bold text-emerald-700 border border-emerald-200 flex items-center justify-center gap-1.5"><svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>Semua cocok 100% dengan sistem!</span></div>
    @endif

    @if($kosong === 0)
    <button type="submit" class="w-full py-3 rounded-2xl text-white font-extrabold text-sm" style="background:linear-gradient(90deg,#059669,#0d9488)">✓ Sahkan Opname Gudang</button>
    @endif
</form>

<form method="POST" action="/gudang/opname/{{ $sesi->id }}/batal" class="mt-2" onsubmit="return confirm('Batalkan sesi opname?')">
    @csrf
    <button type="submit" class="w-full py-2.5 rounded-2xl bg-rose-50 text-rose-600 font-bold text-xs">Batalkan Sesi</button>
</form>
@endsection

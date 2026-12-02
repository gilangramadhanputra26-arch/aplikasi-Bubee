@extends('layouts.gudang')
@section('title','Hitung Opname #'.$sesi->id)
@section('back','/gudang/opname')
@section('content')

<div class="flex items-center justify-between text-xs mb-2">
    <b class="text-slate-900">Sesi Gudang #{{ $sesi->id }}</b>
    <span class="font-bold text-emerald-700">{{ $sesi->terisi() }}/{{ $sesi->total() }} terisi</span>
</div>

@if($product)
<div class="bg-white rounded-2xl shadow-card p-4 border border-slate-100">
    <div class="font-extrabold text-base text-slate-900">{{ $pos + 1 }}/{{ $products->count() }}. {{ $product->nama }}</div>
    @if($product->foto)<img src="/storage/{{ $product->foto }}" alt="{{ $product->nama }}" class="w-full h-36 rounded-2xl object-cover mt-2">@endif

    <form method="POST" action="/gudang/opname/{{ $sesi->id }}/hitung" class="mt-3 space-y-2">
        @csrf
        <input type="hidden" name="next" value="{{ $pos + 1 }}">
        @foreach($product->variants as $v)
        @php $it = $itemMap->get($v->id); @endphp
        @if($it)
        <label class="flex items-center justify-between gap-2 border border-slate-200 rounded-2xl px-3 py-2">
            <div>
                <div class="font-bold text-xs text-slate-800">{{ $v->label() }}</div>
                <div class="text-[11px] text-emerald-700">Gudang sistem: <b>{{ $it->snapshot }}</b></div>
            </div>
            <input name="fisik[{{ $v->id }}]" value="{{ $it->fisik ?? '' }}" type="number" min="0" placeholder="{{ $it->snapshot }}"
                   class="w-20 border border-slate-300 rounded-xl px-2 py-2 text-center font-black text-sm">
        </label>
        @endif
        @endforeach

        <div class="flex gap-2 pt-2">
            @if($pos > 0)<a href="/gudang/opname/{{ $sesi->id }}?p={{ $pos - 1 }}" class="flex-1 text-center bg-slate-100 text-slate-800 font-bold py-3 rounded-2xl text-xs" style="text-decoration:none">← Prev</a>@endif
            <button type="submit" class="flex-[2] text-white font-extrabold py-3 rounded-2xl text-xs" style="background:linear-gradient(90deg,#059669,#0d9488)">Simpan & Lanjut →</button>
        </div>
    </form>
</div>
@endif

<div class="mt-3 flex justify-between text-xs font-extrabold">
    <a href="/gudang/opname/{{ $sesi->id }}?belum=1" class="text-slate-600" style="text-decoration:none">Belum dihitung →</a>
    <a href="/gudang/opname/{{ $sesi->id }}/review" class="text-emerald-700" style="text-decoration:none">Review & Sahkan →</a>
</div>
@endsection

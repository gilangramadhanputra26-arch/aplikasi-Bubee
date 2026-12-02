@extends('layouts.web-gudang')
@section('title','Review Opname Gudang #'.$sesi->id)
@section('content')

<a href="/gudang/opname/{{ $sesi->id }}" class="text-xs font-extrabold text-emerald-700" style="text-decoration:none">← Kembali hitung</a>
<h1 class="font-extrabold text-2xl text-slate-900 mt-1">Review Opname Gudang #{{ $sesi->id }}</h1>
<div class="text-xs text-slate-500">{{ $beda->count() }} selisih ditemukan • {{ $kosong }} varian belum dihitung</div>

@if($kosong > 0)
<div class="rounded-2xl p-3.5 mt-3 text-xs font-bold bg-amber-50 border border-amber-200 text-amber-800">
    Masih ada {{ $kosong }} varian belum dihitung. <a href="/gudang/opname/{{ $sesi->id }}?belum=1" class="underline font-extrabold">Hitung sekarang →</a>
</div>
@endif

<form method="POST" action="/gudang/opname/{{ $sesi->id }}/sahkan" enctype="multipart/form-data" class="mt-4" onsubmit="return confirm('Sahkan opname gudang? Hanya Stok Gudang Ready yang akan disesuaikan sesuai hitungan fisik.')">
    @csrf
    @if($beda->isNotEmpty())
    <div class="bg-white rounded-3xl shadow-card overflow-x-auto border border-slate-100">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[11px] uppercase text-slate-500">
                    <th class="px-4 py-3">Barang & Varian</th>
                    <th class="px-4 py-3 text-center">Snapshot Gudang</th>
                    <th class="px-4 py-3 text-center">Fisik Rak</th>
                    <th class="px-4 py-3 text-center">Selisih</th>
                    <th class="px-4 py-3">Foto Bukti</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($beda as $it)
                @php $d = $it->selisih(); @endphp
                <tr>
                    <td class="px-4 py-3 font-bold text-xs text-slate-900">
                        {{ $it->variant->product->nama ?? 'Produk' }} ({{ $it->variant->label() }})
                    </td>
                    <td class="px-4 py-3 text-center">{{ $it->snapshot }}</td>
                    <td class="px-4 py-3 text-center font-black">{{ $it->fisik }}</td>
                    <td class="px-4 py-3 text-center font-black {{ $d > 0 ? 'text-sky-700' : 'text-rose-600' }}">
                        {{ $d > 0 ? '+'.$d : $d }}
                        @if($it->besar()) <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] bg-amber-100 text-amber-800">Besar</span> @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if($it->besar())
                            <input type="file" name="foto[{{ $it->variant_id }}]" accept="image/*" class="text-xs">
                            @if($it->foto)<div class="text-emerald-700 font-bold mt-1">✓ Sudah ada (<a href="/storage/{{ $it->foto }}" target="_blank" class="underline">lihat</a>)</div>@endif
                        @else
                            <span class="text-slate-400">Tidak wajib</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @elseif($kosong === 0)
    <div class="bg-white rounded-3xl p-8 text-center text-sm font-bold text-emerald-700 border border-emerald-200 flex items-center justify-center gap-2">
        <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span>Semua hitungan fisik cocok 100% dengan Stok Gudang Ready!</span>
    </div>
    @endif

    @if($kosong === 0)
    <button type="submit" class="mt-4 w-full py-3.5 rounded-2xl text-white font-extrabold text-sm shadow-md cursor-pointer" style="background:linear-gradient(90deg,#059669,#0d9488)">
        ✓ Sahkan Opname Stok Gudang Ready
    </button>
    @endif
</form>

<form method="POST" action="/gudang/opname/{{ $sesi->id }}/batal" class="mt-2" onsubmit="return confirm('Batalkan sesi opname gudang? Stok tidak berubah.')">
    @csrf
    <button type="submit" class="w-full py-2.5 rounded-2xl bg-rose-50 text-rose-600 font-bold text-xs cursor-pointer">Batalkan Sesi Opname</button>
</form>
@endsection

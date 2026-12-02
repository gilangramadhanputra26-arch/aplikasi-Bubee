@extends('layouts.web-gudang')
@section('title','Hitung Opname Gudang #'.$sesi->id)
@section('content')

<a href="/gudang/opname" class="text-xs font-extrabold text-emerald-700" style="text-decoration:none">← Semua sesi opname</a>
<h1 class="font-extrabold text-2xl text-slate-900 mt-1">Opname Gudang #{{ $sesi->id }} ({{ $sesi->cakupan }})</h1>
<div class="text-xs text-slate-500">Terisi <b>{{ $sesi->terisi() }}/{{ $sesi->total() }}</b> varian • Membandingkan fisik rak dengan <b>Stok Gudang Ready</b></div>

<div class="grid gap-4 mt-4 lg:grid-cols-3 lg:items-start">
    <div class="bg-white rounded-3xl shadow-card p-4 border border-slate-100">
        <div class="font-extrabold text-sm text-slate-900 mb-2">Daftar Barang</div>
        <input type="text" id="cari-barang-gudang" placeholder="Cari nama barang..." class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs mb-2">
        <div class="space-y-1 max-h-96 overflow-y-auto">
            @foreach($products as $i => $p)
            <a href="/gudang/opname/{{ $sesi->id }}?p={{ $i }}"
               class="item-bg-g block px-3 py-2 rounded-xl text-xs font-bold {{ $i === $pos ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-emerald-50' }}"
               data-nama="{{ strtolower($p->nama) }}" style="text-decoration:none">
                {{ $i + 1 }}. {{ $p->nama }}
            </a>
            @endforeach
        </div>
        <a href="/gudang/opname/{{ $sesi->id }}?belum=1" class="block text-center mt-2 text-xs font-extrabold text-emerald-700" style="text-decoration:none">Lompat ke yang belum dihitung →</a>
    </div>

    <div class="lg:col-span-2 bg-white rounded-3xl shadow-card p-5 border border-slate-100">
        @if($product)
        <div class="font-extrabold text-lg text-slate-900">{{ $pos + 1 }}. {{ $product->nama }}</div>
        @if($product->foto)<img src="/storage/{{ $product->foto }}" alt="{{ $product->nama }}" class="w-full h-48 rounded-2xl object-cover mt-2">@endif

        <form method="POST" action="/gudang/opname/{{ $sesi->id }}/hitung" class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="next" value="{{ $pos + 1 }}">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-[11px] text-slate-400">
                            <th class="py-2 px-2">Varian</th>
                            <th class="py-2 px-2 text-center">Snapshot Gudang</th>
                            <th class="py-2 px-2 text-center">Hitungan Fisik</th>
                            <th class="py-2 px-2 text-center">− / +</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($product->variants as $v)
                        @php $it = $itemMap->get($v->id); @endphp
                        @if($it)
                        <tr>
                            <td class="py-2 px-2 font-bold text-xs text-slate-800">{{ $v->label() }}</td>
                            <td class="py-2 px-2 text-center font-extrabold text-emerald-700">{{ $it->snapshot }}</td>
                            <td class="py-2 px-2 text-center">
                                <input name="fisik[{{ $v->id }}]" value="{{ $it->fisik ?? '' }}" type="number" min="0" placeholder="{{ $it->snapshot }}"
                                       class="w-24 border border-slate-300 rounded-xl px-2 py-2 text-center font-extrabold">
                            </td>
                            <td class="py-2 px-2 text-center">
                                <div class="inline-flex gap-1">
                                    <button type="button" class="w-9 h-9 rounded-xl bg-slate-100 font-extrabold cursor-pointer" onclick="var i=this.closest('tr').querySelector('input'); if(i.value==='') i.value='{{ $it->snapshot }}'; i.stepDown()">−</button>
                                    <button type="button" class="w-9 h-9 rounded-xl bg-slate-100 font-extrabold cursor-pointer" onclick="var i=this.closest('tr').querySelector('input'); if(i.value==='') i.value='{{ $it->snapshot }}'; i.stepUp()">+</button>
                                </div>
                            </td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex gap-2 pt-2">
                @if($pos > 0)
                <a href="/gudang/opname/{{ $sesi->id }}?p={{ $pos - 1 }}" class="flex-1 text-center bg-slate-100 font-bold py-3 rounded-2xl text-sm text-slate-800" style="text-decoration:none">← Sebelumnya</a>
                @endif
                <button type="submit" class="flex-[2] text-white font-extrabold py-3 rounded-2xl text-sm cursor-pointer" style="background:linear-gradient(90deg,#059669,#0d9488)">Simpan & Lanjut →</button>
            </div>
        </form>
        @endif
    </div>
</div>

<div class="text-center mt-4">
    <a href="/gudang/opname/{{ $sesi->id }}/review" class="text-sm font-extrabold text-emerald-700" style="text-decoration:none">Review & Sahkan Opname Gudang →</a>
</div>

<script>
document.getElementById('cari-barang-gudang')?.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.item-bg-g').forEach(el => {
        el.style.display = (!q || (el.dataset.nama || '').includes(q)) ? 'block' : 'none';
    });
});
</script>
@endsection

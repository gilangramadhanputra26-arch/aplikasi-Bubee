@extends('layouts.web-gudang')
@section('title','Stok Keluar Manual Gudang')
@section('content')

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M9 12h6"/></svg>
            </span>
            <span>Lapor Stok Keluar Manual (Stok Gudang)</span>
        </h1>
        <p class="text-xs text-slate-500 mt-1">Catat barang di rak gudang yang rusak di penyimpanan, hilang, atau dipakai untuk sample. Hanya mengurangi <b>Stok Gudang Ready</b>.</p>
    </div>
    <a href="/gudang/mutasi?sumber=gudang" class="px-4 py-2 rounded-2xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50" style="text-decoration:none">Lihat Riwayat Mutasi →</a>
</div>

<div class="max-w-2xl bg-white rounded-3xl shadow-card p-6 border border-slate-100">
    @if($products->isEmpty())
    <div class="text-center py-8">
        <div class="text-3xl mb-2">📦</div>
        <div class="font-extrabold text-sm text-slate-700">Belum ada stok di kantong Stok Gudang Ready</div>
        <div class="text-xs text-slate-400 mt-1">Stok akan muncul di sini setelah barang lolos QC pada menu <a href="/gudang/penerimaan" class="text-emerald-700 font-bold underline">Cek Kedatangan</a>.</div>
    </div>
    @else
    <form method="POST" action="/gudang/stok-keluar" class="space-y-4" onsubmit="return confirm('Catat pengeluaran stok gudang ini? Stok Gudang Ready akan langsung berkurang dan tercatat di mutasi.')">
        @csrf
        <div>
            <label class="block text-xs font-extrabold text-slate-700 mb-1">Pilih Barang & Varian (Hanya yang Ready di Gudang)</label>
            <select name="variant_id" required class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-sm font-semibold">
                <option value="">-- Pilih Varian Ready Gudang --</option>
                @foreach($products as $p)
                    <optgroup label="{{ $p->nama }} (Ready Gudang: {{ $p->stok_gudang }} pcs)">
                        @foreach($p->variants as $v)
                            <option value="{{ $v->id }}" {{ (string) old('variant_id') === (string) $v->id ? 'selected' : '' }}>
                                {{ $p->nama }} — {{ $v->label() }} [Ready Gudang: {{ $v->stok_gudang }} pcs]
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Jumlah Keluar (pcs)</label>
                <input type="number" name="qty" min="1" value="{{ old('qty', 1) }}" required class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-sm font-black">
            </div>
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Alasan Pengeluaran</label>
                <select name="alasan" required class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-sm font-bold">
                    <option value="rusak" {{ old('alasan') === 'rusak' ? 'selected' : '' }}>Rusak / Cacat di Rak Gudang</option>
                    <option value="hilang" {{ old('alasan') === 'hilang' ? 'selected' : '' }}>Hilang / Selisih</option>
                    <option value="sample" {{ old('alasan') === 'sample' ? 'selected' : '' }}>Dipakai Sample / Foto Produk</option>
                    <option value="lainnya" {{ old('alasan') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-extrabold text-slate-700 mb-1">Catatan / Keterangan (opsional)</label>
            <input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="200" placeholder="Contoh: Jatuh saat pemindahan rak B2" class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-sm">
        </div>

        <button type="submit" class="w-full py-3.5 rounded-2xl text-white font-extrabold text-sm shadow-md cursor-pointer" style="background:linear-gradient(90deg,#d97706,#ea580c)">
            Catat Stok Keluar Gudang →
        </button>
    </form>
    @endif
</div>
@endsection

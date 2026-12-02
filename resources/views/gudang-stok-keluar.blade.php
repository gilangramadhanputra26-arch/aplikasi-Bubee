@extends('layouts.gudang')
@section('title','Stok Keluar Manual')
@section('back','/gudang')
@section('content')

<h1 class="font-extrabold text-lg text-slate-900 mb-1">Lapor Stok Keluar Manual</h1>
<p class="text-[11px] text-slate-500 mb-3">Mengurangi <b>Stok Gudang Ready</b> & otomatis lapor ke Admin. Wajib foto bukti (rusak/sample) atau kronologi (hilang).</p>

<div class="bg-white rounded-2xl shadow-card p-4 border border-slate-100">
    @if($products->isEmpty())
    <div class="text-center py-6 text-xs text-slate-400">
        Belum ada stok ready di gudang. Lakukan QC kedatangan terlebih dahulu.
    </div>
    @else
    <form method="POST" action="/gudang/stok-keluar" enctype="multipart/form-data" class="space-y-3" onsubmit="return confirm('Catat stok keluar gudang & laporkan ke Admin?')">
        @csrf
        <div>
            <label class="block text-[11px] font-extrabold text-slate-700 mb-1">Pilih Varian Ready Gudang</label>
            <select name="variant_id" required class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold">
                <option value="">-- Pilih Varian --</option>
                @foreach($products as $p)
                    <optgroup label="{{ $p->nama }}">
                        @foreach($p->variants as $v)
                            <option value="{{ $v->id }}" {{ (string) old('variant_id') === (string) $v->id ? 'selected' : '' }}>
                                {{ $p->nama }} ({{ $v->label() }}) — Ready {{ $v->stok_gudang }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[11px] font-extrabold text-slate-700 mb-1">Jumlah (pcs)</label>
                <input type="number" name="qty" min="1" value="{{ old('qty', 1) }}" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-black">
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-slate-700 mb-1">Alasan</label>
                <select name="alasan" id="skm-alasan" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                    <option value="rusak">Rusak di Rak (Wajib Foto)</option>
                    <option value="sample">Sample (Wajib Foto)</option>
                    <option value="hilang">Hilang (Wajib Kronologi)</option>
                    <option value="lainnya">Lainnya (Wajib Foto)</option>
                </select>
            </div>
        </div>
        <div>
            <label id="skm-foto-lbl" class="block text-[11px] font-extrabold text-rose-700 mb-1">📷 Foto Bukti (WAJIB) *</label>
            <input type="file" name="foto_bukti" id="skm-foto" accept="image/*" capture="environment" required class="w-full text-[11px]">
        </div>
        <div>
            <label id="skm-cat-lbl" class="block text-[11px] font-extrabold text-slate-700 mb-1">Catatan / Kronologi</label>
            <input type="text" name="catatan" id="skm-cat" value="{{ old('catatan') }}" maxlength="250" placeholder="Keterangan singkat..." class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs">
        </div>
        <button type="submit" class="w-full py-3 rounded-2xl text-white font-extrabold text-xs" style="background:linear-gradient(90deg,#d97706,#ea580c)">Simpan & Laporkan ke Admin</button>
    </form>
    <script>
    (function() {
        const a = document.getElementById('skm-alasan'), f = document.getElementById('skm-foto'), fl = document.getElementById('skm-foto-lbl'), c = document.getElementById('skm-cat'), cl = document.getElementById('skm-cat-lbl');
        function s() {
            const h = a.value === 'hilang';
            f.required = !h;
            fl.textContent = h ? '📷 Foto Bukti (opsional)' : '📷 Foto Bukti (WAJIB) *';
            c.required = h;
            cl.textContent = h ? '📝 Kronologi (WAJIB min 10 huruf) *' : 'Catatan / Kronologi';
        }
        a?.addEventListener('change', s); s();
    })();
    </script>
    @endif
</div>
@endsection

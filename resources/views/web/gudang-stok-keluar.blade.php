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
        <p class="text-xs text-slate-500 mt-1">Setiap laporan otomatis mengirim <b>Notifikasi Peringatan ke Admin</b> & wajib bukti foto (rusak/sample/lainnya) atau kronologi rinci (hilang).</p>
    </div>
    <a href="/gudang/mutasi?sumber=gudang" class="px-4 py-2 rounded-2xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50" style="text-decoration:none">Lihat Riwayat Mutasi →</a>
</div>

<div class="max-w-2xl bg-white rounded-3xl shadow-card p-6 border border-slate-100">
    @if($products->isEmpty())
    <div class="text-center py-8">
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center mx-auto mb-2 border border-emerald-100"><svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg></div>
        <div class="font-extrabold text-sm text-slate-700">Belum ada stok di kantong Stok Gudang Ready</div>
        <div class="text-xs text-slate-400 mt-1">Stok akan muncul di sini setelah barang lolos QC pada menu <a href="/gudang/penerimaan" class="text-emerald-700 font-bold underline">Cek Kedatangan</a>.</div>
    </div>
    @else
    <form method="POST" action="/gudang/stok-keluar" enctype="multipart/form-data" class="space-y-4" onsubmit="return confirm('Catat pengeluaran stok gudang ini? Laporan beserta bukti akan langsung dikirim ke notifikasi Admin.')">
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
                <select name="alasan" id="sk-alasan" required class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-sm font-bold">
                    <option value="rusak" {{ old('alasan', 'rusak') === 'rusak' ? 'selected' : '' }}>Rusak / Cacat di Rak Gudang (Wajib Foto)</option>
                    <option value="sample" {{ old('alasan') === 'sample' ? 'selected' : '' }}>Dipakai Sample / Foto Produk (Wajib Foto)</option>
                    <option value="hilang" {{ old('alasan') === 'hilang' ? 'selected' : '' }}>Hilang / Selisih (Wajib Kronologi)</option>
                    <option value="lainnya" {{ old('alasan') === 'lainnya' ? 'selected' : '' }}>Lainnya (Wajib Foto)</option>
                </select>
            </div>
        </div>

        <div>
            <label id="sk-foto-lbl" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-rose-700 mb-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Foto Bukti Barang (WAJIB, maks 2MB) *</span></label>
            <input type="file" name="foto_bukti" id="sk-foto" accept="image/*" capture="environment" required class="w-full text-xs border border-rose-300 bg-rose-50/40 rounded-2xl px-3.5 py-2.5">
        </div>

        <div>
            <label id="sk-cat-lbl" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-slate-700 mb-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Catatan / Kronologi Kejadian</span></label>
            <input type="text" name="catatan" id="sk-catatan" value="{{ old('catatan') }}" maxlength="250" placeholder="Contoh: Jatuh saat pemindahan rak B2, tutup pecah" class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-sm">
        </div>

        <button type="submit" class="w-full py-3.5 rounded-2xl text-white font-extrabold text-sm shadow-md cursor-pointer" style="background:linear-gradient(90deg,#d97706,#ea580c)">
            Catat Stok Keluar & Laporkan ke Admin →
        </button>
    </form>

    <script>
    (function() {
        const alasan = document.getElementById('sk-alasan');
        const foto = document.getElementById('sk-foto');
        const fotoLbl = document.getElementById('sk-foto-lbl');
        const cat = document.getElementById('sk-catatan');
        const catLbl = document.getElementById('sk-cat-lbl');
        const camSvg = '<svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>';
        const docSvg = '<svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>';
        function syncSk() {
            const isHilang = alasan.value === 'hilang';
            foto.required = !isHilang;
            fotoLbl.innerHTML = camSvg + '<span>' + (isHilang ? 'Foto Bukti Rak Kosong (opsional)' : 'Foto Bukti Barang (WAJIB, maks 2MB) *') + '</span>';
            fotoLbl.className = 'inline-flex items-center gap-1.5 text-xs font-extrabold mb-1 ' + (isHilang ? 'text-slate-600' : 'text-rose-700');
            cat.required = isHilang;
            cat.minLength = isHilang ? 10 : 0;
            catLbl.innerHTML = docSvg + '<span>' + (isHilang ? 'Kronologi Kehilangan (WAJIB minimal 10 karakter) *' : 'Catatan / Keterangan (opsional)') + '</span>';
            catLbl.className = 'inline-flex items-center gap-1.5 text-xs font-extrabold mb-1 ' + (isHilang ? 'text-rose-700' : 'text-slate-700');
        }
        alasan?.addEventListener('change', syncSk);
        syncSk();
    })();
    </script>
    @endif
</div>
@endsection

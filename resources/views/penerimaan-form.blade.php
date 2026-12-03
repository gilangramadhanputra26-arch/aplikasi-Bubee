@extends('layouts.admin')
@php
    $isEdit = isset($penerimaan) && $penerimaan !== null;
@endphp
@section('title', $isEdit ? 'Edit '.$penerimaan->no_surat_jalan : 'Catat Kedatangan')
@section('back', $isEdit ? '/admin/penerimaan/'.$penerimaan->id : '/admin/penerimaan')
@section('content')
@php
$productsPayload = $products->map(function($p) {
    return [
        'id' => $p->id,
        'nama' => $p->nama,
        'kategori' => $p->kategori ?? 'Tumbler',
        'stok' => (int) $p->stok,
        'variants' => $p->variants->map(function($v) {
            return [
                'id' => $v->id,
                'label' => $v->label(),
                'ukuran' => $v->ukuran,
                'warna' => $v->warna,
                'stok' => (int) $v->stok,
            ];
        })->values(),
    ];
})->values();

$initialItemsPayload = [];
if (old('items')) {
    foreach (array_values(old('items')) as $oi) {
        $initialItemsPayload[] = [
            'is_baru' => !empty($oi['is_baru']),
            'product_id' => !empty($oi['product_id']) ? (int) $oi['product_id'] : null,
            'variant_id' => !empty($oi['variant_id']) ? (int) $oi['variant_id'] : null,
            'nama_baru' => $oi['nama_baru'] ?? '',
            'harga_enduser' => $oi['harga_enduser'] ?? '',
            'harga_reseller' => $oi['harga_reseller'] ?? '',
            'qty_klaim' => $oi['qty_klaim'] ?? '',
        ];
    }
} elseif ($isEdit) {
    foreach ($penerimaan->items as $it) {
        $initialItemsPayload[] = [
            'is_baru' => false,
            'product_id' => (int) $it->product_id,
            'variant_id' => $it->variant_id ? (int) $it->variant_id : null,
            'nama_baru' => '',
            'harga_enduser' => '',
            'harga_reseller' => '',
            'qty_klaim' => (int) $it->qty_klaim,
        ];
    }
}
@endphp

<div class="flex items-center gap-2 mb-1">
    <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-800 flex items-center justify-center shrink-0">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
    </div>
    <h1 class="font-extrabold text-lg text-slate-900">{{ $isEdit ? 'Edit Kedatangan' : 'Catat Kedatangan' }}</h1>
</div>
<div class="text-xs text-slate-500 mb-2">
    @if($isEdit)
        Edit sebelum dicek Staff Gudang. Daftar terbaru langsung muncul di Portal Gudang.
    @else
        Alur: (1) Catat &rarr; (2) Cek Gudang &rarr; (3) ACC Admin &rarr; (4) Stok Ready.
    @endif
</div>

<form method="POST" action="{{ $isEdit ? '/admin/penerimaan/'.$penerimaan->id : '/admin/penerimaan' }}" enctype="multipart/form-data" id="form-penerimaan" class="glass rounded-3xl shadow-card p-4 space-y-3 text-sm">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="px-3 py-2 rounded-2xl bg-purple-50 border border-purple-200 text-[11px] font-bold text-purple-900 flex justify-between items-center">
        <span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Dicatat:</span></span>
        <span class="font-mono">{{ ($isEdit ? $penerimaan->created_at : now())->format('d M Y • H:i') }} WIB</span>
    </div>

    <input name="no_surat_jalan" placeholder="No. surat jalan supplier *" maxlength="50" class="w-full bg-white border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-purple-600 transition" required value="{{ old('no_surat_jalan', $isEdit ? $penerimaan->no_surat_jalan : '') }}">
    <input name="supplier" placeholder="Supplier (opsional, cth: TYESO Official)" maxlength="100" class="w-full bg-white border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-purple-600 transition" value="{{ old('supplier', $isEdit ? $penerimaan->supplier : '') }}">
    @php $curAssignedM = (string) old('assigned_to', $isEdit ? ($penerimaan->assigned_to ?? '') : ''); @endphp
    <select name="assigned_to" class="w-full bg-white border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs font-bold text-slate-800">
        <option value="">Tugaskan: Semua Staff Gudang</option>
        @foreach($staffGudang ?? [] as $sg)
            <option value="{{ $sg->id }}" {{ $curAssignedM === (string) $sg->id ? 'selected' : '' }}>PIC: {{ $sg->name }}</option>
        @endforeach
    </select>
    <input name="catatan_admin" placeholder="Instruksi khusus untuk gudang (opsional)" maxlength="500" class="w-full bg-white border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs text-slate-800" value="{{ old('catatan_admin', $isEdit ? $penerimaan->catatan_admin : '') }}">
    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-2.5">
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Foto Surat Jalan Asli (opsional)</label>
        <input type="file" name="foto_surat_jalan" accept="image/*" class="w-full text-[11px]">
        @if($isEdit && $penerimaan->foto_surat_jalan)
            <a href="/storage/{{ $penerimaan->foto_surat_jalan }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[10px] font-bold text-purple-700 underline">Foto tersimpan (unggah baru untuk mengganti) ↗</a>
        @endif
    </div>
    <input type="hidden" name="blind_count" value="0">
    @php $curBlindM = old('blind_count', $isEdit ? ($penerimaan->blind_count ? '1' : '0') : '1'); @endphp
    <label class="flex items-start gap-2 p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs">
        <input type="checkbox" name="blind_count" value="1" {{ (string) $curBlindM === '1' ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded">
        <div>
            <div class="font-extrabold text-emerald-900 inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>Mode Blind Count (Anti-Curang)</span></div>
            <div class="text-[10px] text-emerald-800">Sembunyikan angka klaim dari Staff Gudang agar wajib hitung fisik nyata.</div>
        </div>
    </label>

    <div id="baris-wrap" class="space-y-3">
        <div class="baris border border-slate-200 rounded-2xl p-3 bg-white shadow-xs space-y-2.5 relative transition" data-index="0">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <div class="flex items-center gap-1.5">
                    <span class="baris-num w-5 h-5 rounded-full bg-purple-100 text-purple-900 font-extrabold text-[11px] flex items-center justify-center">1</span>
                    <label class="flex items-center gap-1.5 text-xs font-bold text-purple-900 cursor-pointer select-none">
                        <input type="checkbox" name="items[0][is_baru]" value="1" class="is-baru w-4 h-4 rounded text-purple-600 focus:ring-purple-500">
                        Barang baru (belum di katalog)
                    </label>
                </div>
                <button type="button" class="btn-hapus-baris text-xs text-rose-500 hover:text-rose-700 font-bold flex items-center gap-1" style="display:none">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    Hapus
                </button>
            </div>

            {{-- BLOK PENCARIAN BARANG LAMA --}}
            <div class="lama-box space-y-2.5">
                {{-- 1. Input Pencarian Produk --}}
                <div class="prod-search-container relative">
                    <label class="text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-purple-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        <span>Cari & Pilih Barang:</span>
                        <span class="text-rose-500">*</span>
                    </label>
                    
                    <div class="prod-input-wrap relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        </span>
                        <input type="text" class="prod-cari w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-8 py-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-600 focus:bg-white transition" placeholder="Ketik nama atau kode barang..." autocomplete="off">
                        <button type="button" class="prod-clear-btn absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 text-xs font-bold" style="display:none">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    {{-- Dropdown Hasil Pencarian --}}
                    <div class="prod-dropdown absolute left-0 right-0 mt-1 bg-white border border-purple-200 rounded-2xl shadow-xl z-30 max-h-56 overflow-y-auto hidden">
                        <div class="p-2 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-semibold bg-purple-50/50">
                            <span class="prod-dropdown-count">Pilih barang:</span>
                        </div>
                        <div class="prod-results-list divide-y divide-slate-100"></div>
                    </div>

                    {{-- Badge Barang Terpilih --}}
                    <div class="prod-selected-badge mt-1.5 p-2.5 rounded-xl bg-purple-50/80 border border-purple-200 flex items-center justify-between gap-2" style="display:none">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-6 h-6 rounded-lg bg-purple-600 text-white flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <div class="truncate">
                                <div class="prod-selected-nama font-extrabold text-xs text-purple-950 truncate"></div>
                                <div class="prod-selected-meta text-[10px] text-purple-700 font-semibold"></div>
                            </div>
                        </div>
                        <button type="button" class="btn-ganti-prod shrink-0 px-2 py-1 text-[10px] font-bold text-purple-700 bg-white border border-purple-200 rounded-lg hover:bg-purple-100">
                            Ganti
                        </button>
                    </div>

                    <input type="hidden" name="items[0][product_id]" class="prod-id-val" required>
                </div>

                {{-- 2. Pilihan Varian Pintar --}}
                <div class="varian-container p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-purple-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 10 5-10 5L2 7l10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
                            <span>Pilih Varian (Ukuran / Warna):</span>
                            <span class="text-rose-500">*</span>
                        </label>
                        <span class="var-badge-info text-[10px] font-bold text-purple-700"></span>
                    </div>

                    <div class="var-filter-wrap relative" style="display:none">
                        <input type="text" class="var-filter-input w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-xs text-slate-700" placeholder="Saring varian (cth: Pink)..." autocomplete="off">
                    </div>

                    <div class="var-placeholder text-xs text-slate-400 italic py-1 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                        <span>Pilih barang di atas terlebih dahulu.</span>
                    </div>

                    <div class="var-pills-list flex flex-wrap gap-1" style="display:none"></div>

                    <input type="hidden" name="items[0][variant_id]" class="var-id-val" value="">
                </div>
            </div>

            {{-- BLOK INPUT BARANG BARU --}}
            <div class="baru-fields space-y-2 rounded-2xl border border-dashed border-purple-300 bg-purple-50/70 p-3" style="display:none">
                <div>
                    <label class="block text-xs font-bold text-purple-950 mb-0.5">Nama Barang Baru *</label>
                    <input name="items[0][nama_baru]" placeholder="Contoh: TYESO Tumbler 500mL" maxlength="100" class="w-full bg-white border border-purple-200 rounded-xl px-2.5 py-2 text-xs font-bold text-slate-800">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700">Retail (Rp)</label>
                        <input name="items[0][harga_enduser]" type="number" min="0" placeholder="Rp" class="w-full bg-white border border-purple-200 rounded-xl px-2.5 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700">Reseller (Rp)</label>
                        <input name="items[0][harga_reseller]" type="number" min="0" placeholder="Rp" class="w-full bg-white border border-purple-200 rounded-xl px-2.5 py-1.5 text-xs">
                    </div>
                </div>
            </div>

            {{-- KUANTITAS KEDATANGAN --}}
            <div class="pt-0.5">
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-purple-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                        <span>Jumlah Barang (Klaim Surat Jalan)</span>
                        <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-1">
                        <button type="button" class="btn-qty-quick px-1.5 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-purple-100 rounded text-slate-600" data-add="10">+10</button>
                        <button type="button" class="btn-qty-quick px-1.5 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-purple-100 rounded text-slate-600" data-add="50">+50</button>
                    </div>
                </div>
                <input name="items[0][qty_klaim]" type="number" min="1" max="100000" placeholder="Masukkan kuantitas pcs" class="qty-input w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-extrabold text-slate-800 focus:outline-none focus:ring-2 focus:ring-purple-600" required>
            </div>
        </div>
    </div>

    <button type="button" id="tambah-baris-btn" class="w-full bg-purple-50 hover:bg-purple-100 text-purple-900 font-bold py-2.5 rounded-2xl text-xs transition border border-purple-200 flex items-center justify-center gap-1">
        + Tambah Baris Barang
    </button>
    <button type="submit" class="w-full text-white font-extrabold py-3 rounded-2xl shadow-md text-xs tracking-wide cursor-pointer" style="background:linear-gradient(90deg,#4c1d95,#ec4899)">
        {{ $isEdit ? 'SIMPAN PERUBAHAN SURAT JALAN' : 'SIMPAN CATATAN KEDATANGAN' }}
    </button>
</form>

<script>
(function(){
    const PRODUCTS = @json($productsPayload);
    const INITIAL_ITEMS = @json($initialItemsPayload);
    const form = document.getElementById('form-penerimaan');
    const wrap = document.getElementById('baris-wrap');
    let nextIndex = 1;

    function initRow(row) {
        const cbBaru = row.querySelector('.is-baru');
        const lamaBox = row.querySelector('.lama-box');
        const baruFields = row.querySelector('.baru-fields');
        const prodCari = row.querySelector('.prod-cari');
        const prodClearBtn = row.querySelector('.prod-clear-btn');
        const prodDropdown = row.querySelector('.prod-dropdown');
        const prodResultsList = row.querySelector('.prod-results-list');
        const prodDropdownCount = row.querySelector('.prod-dropdown-count');
        const prodSelectedBadge = row.querySelector('.prod-selected-badge');
        const prodSelectedNama = row.querySelector('.prod-selected-nama');
        const prodSelectedMeta = row.querySelector('.prod-selected-meta');
        const btnGantiProd = row.querySelector('.btn-ganti-prod');
        const prodIdVal = row.querySelector('.prod-id-val');
        const prodInputWrap = row.querySelector('.prod-input-wrap');

        const varContainer = row.querySelector('.varian-container');
        const varBadgeInfo = row.querySelector('.var-badge-info');
        const varFilterWrap = row.querySelector('.var-filter-wrap');
        const varFilterInput = row.querySelector('.var-filter-input');
        const varPlaceholder = row.querySelector('.var-placeholder');
        const varPillsList = row.querySelector('.var-pills-list');
        const varIdVal = row.querySelector('.var-id-val');

        const qtyInput = row.querySelector('.qty-input');
        const quickBtns = row.querySelectorAll('.btn-qty-quick');
        const btnHapus = row.querySelector('.btn-hapus-baris');

        function clearVariantError() {
            if (varContainer) {
                varContainer.classList.remove('border-rose-400', 'bg-rose-50');
                varContainer.classList.add('border-slate-200/70', 'bg-slate-50');
            }
        }

        function toggleBaru() {
            const isBaru = cbBaru.checked;
            if (isBaru) {
                lamaBox.style.display = 'none';
                baruFields.style.display = 'block';
                prodIdVal.required = false;
                prodIdVal.value = '';
                varIdVal.value = '';
                varIdVal.dataset.required = '0';
                clearVariantError();
                const nb = row.querySelector('input[name*="[nama_baru]"]');
                if (nb) nb.required = true;
            } else {
                lamaBox.style.display = 'block';
                baruFields.style.display = 'none';
                prodIdVal.required = true;
                const nb = row.querySelector('input[name*="[nama_baru]"]');
                if (nb) nb.required = false;
            }
        }
        cbBaru.addEventListener('change', toggleBaru);

        function renderSearchResults(query) {
            const q = (query || '').trim().toLowerCase();
            const matched = PRODUCTS.filter(p => {
                if (!q) return true;
                if (p.nama.toLowerCase().includes(q)) return true;
                if (p.kategori && p.kategori.toLowerCase().includes(q)) return true;
                return p.variants && p.variants.some(v => (v.label && v.label.toLowerCase().includes(q)) || (v.warna && v.warna.toLowerCase().includes(q)));
            });

            prodResultsList.innerHTML = '';
            if (matched.length === 0) {
                prodDropdownCount.textContent = 'Tidak ada hasil';
                prodResultsList.innerHTML = '<div class="p-3 text-center text-xs text-slate-400">Barang tidak ditemukan.</div>';
                prodDropdown.classList.remove('hidden');
                return;
            }

            prodDropdownCount.textContent = matched.length + ' barang ditemukan';
            matched.slice(0, 25).forEach(p => {
                const itemEl = document.createElement('div');
                itemEl.className = 'prod-item px-3 py-2 text-xs hover:bg-purple-50 cursor-pointer flex items-center justify-between gap-2';
                const varCount = p.variants ? p.variants.length : 0;
                itemEl.innerHTML = `
                    <div class="truncate">
                        <div class="font-bold text-slate-900 truncate">${p.nama}</div>
                        <div class="text-[10px] text-slate-400 font-semibold">${p.kategori || 'Tumbler'} • ${varCount} varian</div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${p.stok > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}">
                        Stok ${p.stok}
                    </span>
                `;
                itemEl.addEventListener('click', () => selectProduct(p));
                prodResultsList.appendChild(itemEl);
            });

            prodDropdown.classList.remove('hidden');
        }

        function selectProduct(p, preselectVariantId = null) {
            prodIdVal.value = p.id;
            prodSelectedNama.textContent = p.nama;
            const varCount = p.variants ? p.variants.length : 0;
            prodSelectedMeta.textContent = `Stok: ${p.stok} pcs • ${varCount > 0 ? varCount + ' varian' : 'Tanpa varian'}`;
            
            prodSelectedBadge.style.display = 'flex';
            prodInputWrap.style.display = 'none';
            prodDropdown.classList.add('hidden');
            prodClearBtn.style.display = 'none';

            setupVariants(p, preselectVariantId);
        }

        btnGantiProd.addEventListener('click', () => {
            prodIdVal.value = '';
            prodSelectedBadge.style.display = 'none';
            prodInputWrap.style.display = 'block';
            prodCari.value = '';
            prodClearBtn.style.display = 'none';
            prodCari.focus();
            renderSearchResults('');
            resetVariants();
        });

        function setupVariants(p, preselectVariantId = null) {
            varIdVal.value = '';
            varIdVal.dataset.required = '0';
            varPillsList.innerHTML = '';
            clearVariantError();
            const variants = p.variants || [];

            if (variants.length === 0) {
                varPlaceholder.style.display = 'flex';
                varPlaceholder.innerHTML = '<span class="inline-flex items-center gap-1 text-emerald-700 font-bold"><svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> Produk tanpa varian khusus (Default).</span>';
                varFilterWrap.style.display = 'none';
                varPillsList.style.display = 'none';
                varBadgeInfo.textContent = 'Default';
                return;
            }

            if (variants.length === 1) {
                varIdVal.value = variants[0].id;
                varPlaceholder.style.display = 'flex';
                varPlaceholder.innerHTML = `<span class="inline-flex items-center gap-1 text-purple-900 font-bold"><svg class="w-3.5 h-3.5 text-purple-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> Varian Otomatis: ${variants[0].label}</span> <span class="text-slate-400 font-normal ml-1">(Stok: ${variants[0].stok})</span>`;
                varFilterWrap.style.display = 'none';
                varPillsList.style.display = 'none';
                varBadgeInfo.textContent = variants[0].label;
                return;
            }

            // Multiple varian: wajib pilih salah satu
            varIdVal.dataset.required = '1';
            varPlaceholder.style.display = 'none';
            varPillsList.style.display = 'flex';
            varBadgeInfo.textContent = 'Wajib pilih (' + variants.length + ')';

            if (variants.length > 4) {
                varFilterWrap.style.display = 'block';
                varFilterInput.value = '';
            } else {
                varFilterWrap.style.display = 'none';
            }

            variants.forEach(v => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'var-pill-btn px-2.5 py-1 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-700 cursor-pointer';
                btn.setAttribute('data-label', (v.label || '').toLowerCase());
                btn.innerHTML = `${v.label} <span class="text-[10px] text-slate-400 font-normal">(${v.stok})</span>`;
                btn.addEventListener('click', () => selectVariant(v.id, btn));
                varPillsList.appendChild(btn);

                if (preselectVariantId && String(preselectVariantId) === String(v.id)) {
                    selectVariant(v.id, btn);
                }
            });
        }

        function selectVariant(vid, activeBtn) {
            varIdVal.value = vid;
            clearVariantError();
            varPillsList.querySelectorAll('.var-pill-btn').forEach(btn => {
                btn.classList.remove('bg-purple-900', 'text-white', 'border-purple-900');
                btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
            });
            if (activeBtn) {
                activeBtn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
                activeBtn.classList.add('bg-purple-900', 'text-white', 'border-purple-900');
            }
        }

        varFilterInput.addEventListener('input', () => {
            const fv = varFilterInput.value.trim().toLowerCase();
            varPillsList.querySelectorAll('.var-pill-btn').forEach(btn => {
                const label = btn.getAttribute('data-label');
                if (!label) return;
                btn.style.display = (!fv || label.includes(fv)) ? 'inline-block' : 'none';
            });
        });

        function resetVariants() {
            varIdVal.value = '';
            varIdVal.dataset.required = '0';
            clearVariantError();
            varPillsList.innerHTML = '';
            varPillsList.style.display = 'none';
            varFilterWrap.style.display = 'none';
            varPlaceholder.style.display = 'flex';
            varPlaceholder.innerHTML = '<svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg><span>Pilih barang di atas terlebih dahulu.</span>';
            varBadgeInfo.textContent = '';
        }

        prodCari.addEventListener('focus', () => renderSearchResults(prodCari.value));
        prodCari.addEventListener('input', () => {
            prodClearBtn.style.display = prodCari.value ? 'flex' : 'none';
            renderSearchResults(prodCari.value);
        });
        prodClearBtn.addEventListener('click', () => {
            prodCari.value = '';
            prodClearBtn.style.display = 'none';
            renderSearchResults('');
            prodCari.focus();
        });

        quickBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const add = parseInt(btn.getAttribute('data-add'), 10) || 0;
                qtyInput.value = (parseInt(qtyInput.value, 10) || 0) + add;
                qtyInput.focus();
            });
        });

        if (btnHapus) {
            btnHapus.addEventListener('click', () => {
                if (wrap.querySelectorAll('.baris').length > 1) {
                    row.remove();
                    renumberRows();
                }
            });
        }

        row._applyInitial = function(item) {
            if (!item) return;
            if (item.is_baru) {
                cbBaru.checked = true;
                toggleBaru();
                const nb = row.querySelector('input[name*="[nama_baru]"]');
                const he = row.querySelector('input[name*="[harga_enduser]"]');
                const hr = row.querySelector('input[name*="[harga_reseller]"]');
                if (nb) nb.value = item.nama_baru || '';
                if (he) he.value = item.harga_enduser || '';
                if (hr) hr.value = item.harga_reseller || '';
            } else if (item.product_id) {
                const found = PRODUCTS.find(p => String(p.id) === String(item.product_id));
                if (found) {
                    selectProduct(found, item.variant_id || null);
                }
            }
            if (item.qty_klaim !== '' && item.qty_klaim !== null && item.qty_klaim !== undefined) {
                qtyInput.value = item.qty_klaim;
            }
        };
    }

    document.addEventListener('click', (e) => {
        wrap.querySelectorAll('.baris').forEach(row => {
            const container = row.querySelector('.prod-search-container');
            const dropdown = row.querySelector('.prod-dropdown');
            if (container && dropdown && !container.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    });

    function renumberRows() {
        const rows = wrap.querySelectorAll('.baris');
        rows.forEach((row, i) => {
            row.setAttribute('data-index', i);
            const num = row.querySelector('.baris-num');
            if (num) num.textContent = i + 1;
            row.querySelectorAll('input').forEach(input => {
                if (input.name) input.name = input.name.replace(/items\[\d+\]/, `items[${i}]`);
            });
            const btnHapus = row.querySelector('.btn-hapus-baris');
            if (btnHapus) btnHapus.style.display = rows.length > 1 ? 'flex' : 'none';
        });
    }

    function appendNewRow() {
        const firstRow = wrap.querySelector('.baris');
        const clone = firstRow.cloneNode(true);
        const newIdx = nextIndex++;
        clone.setAttribute('data-index', newIdx);

        clone.querySelectorAll('input').forEach(input => {
            if (input.name) input.name = input.name.replace(/items\[\d+\]/, `items[${newIdx}]`);
            if (input.type === 'checkbox') input.checked = false;
            else input.value = '';
        });

        clone.querySelector('.prod-input-wrap').style.display = 'block';
        clone.querySelector('.prod-selected-badge').style.display = 'none';
        clone.querySelector('.prod-dropdown').classList.add('hidden');
        clone.querySelector('.prod-clear-btn').style.display = 'none';
        clone.querySelector('.lama-box').style.display = 'block';
        clone.querySelector('.baru-fields').style.display = 'none';
        clone.querySelector('.var-placeholder').style.display = 'flex';
        clone.querySelector('.var-placeholder').innerHTML = '<svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg><span>Pilih barang di atas terlebih dahulu.</span>';
        clone.querySelector('.var-pills-list').innerHTML = '';
        clone.querySelector('.var-pills-list').style.display = 'none';
        clone.querySelector('.var-filter-wrap').style.display = 'none';
        clone.querySelector('.var-badge-info').textContent = '';
        const vVal = clone.querySelector('.var-id-val');
        if (vVal) vVal.dataset.required = '0';

        wrap.appendChild(clone);
        initRow(clone);
        renumberRows();
        return clone;
    }

    document.getElementById('tambah-baris-btn').addEventListener('click', () => {
        appendNewRow();
    });

    form?.addEventListener('submit', (e) => {
        const rows = wrap.querySelectorAll('.baris');
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            if (row.querySelector('.is-baru')?.checked) continue;
            if (!row.querySelector('.prod-id-val')?.value) {
                e.preventDefault();
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                alert('Baris ' + (i + 1) + ': silakan pilih barang terlebih dahulu.');
                return;
            }
            const varInput = row.querySelector('.var-id-val');
            if (varInput && varInput.dataset.required === '1' && !varInput.value) {
                e.preventDefault();
                const vc = row.querySelector('.varian-container');
                if (vc) {
                    vc.classList.remove('border-slate-200/70', 'bg-slate-50');
                    vc.classList.add('border-rose-400', 'bg-rose-50');
                }
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                alert('Baris ' + (i + 1) + ': wajib memilih varian (ukuran/warna) untuk produk ini.');
                return;
            }
        }
    });

    const firstRow = wrap.querySelector('.baris');
    initRow(firstRow);
    if (Array.isArray(INITIAL_ITEMS) && INITIAL_ITEMS.length > 0) {
        firstRow._applyInitial(INITIAL_ITEMS[0]);
        for (let i = 1; i < INITIAL_ITEMS.length; i++) {
            const r = appendNewRow();
            r._applyInitial(INITIAL_ITEMS[i]);
        }
    }
})();
</script>
@endsection

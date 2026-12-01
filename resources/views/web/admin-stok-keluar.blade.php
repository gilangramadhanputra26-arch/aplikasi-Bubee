@extends('layouts.web-admin')
@section('title','Catat Barang Keluar')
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
@endphp

<div class="max-w-2xl">
    <a href="/admin/mutasi" class="text-xs font-bold text-slate-600 hover:text-slate-900 inline-flex items-center gap-1 mb-2" style="text-decoration:none">
        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        <span>Kembali ke Riwayat Mutasi Stok</span>
    </a>

    <h1 class="font-extrabold text-2xl mt-1 text-slate-900 flex items-center gap-2.5">
        <span class="w-9 h-9 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center shrink-0 shadow-xs">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </span>
        <span>Catat Barang Keluar Manual</span>
    </h1>
    <div class="text-xs text-slate-500 mb-4">Pengeluaran stok manual (barang rusak, hilang, sample, atau cacat). Stok fisik gudang langsung berkurang dan tercatat di mutasi.</div>

    <form method="POST" action="/admin/stok-keluar" class="bg-white rounded-3xl shadow-card p-6 space-y-4 border border-slate-100" onsubmit="return confirm('Keluarkan stok barang ini? Tindakan ini langsung memotong stok fisik gudang.')">
        @csrf

        {{-- 1. PENCARIAN & PEMILIHAN BARANG --}}
        <div class="prod-search-container relative">
            <label class="text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-purple-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <span>Cari & Pilih Barang:</span>
                <span class="text-rose-500">*</span>
            </label>

            {{-- Input Pencarian --}}
            <div class="prod-input-wrap relative">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </span>
                <input type="text" id="prod-cari" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-8 py-2.5 text-xs font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-600 focus:border-purple-600 focus:bg-white transition" placeholder="Ketik nama atau kode barang (cth: TS-8827, HQ-001)..." autocomplete="off">
                <button type="button" id="prod-clear-btn" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 text-xs font-bold" style="display:none" title="Reset pencarian">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            {{-- Floating Dropdown Hasil Pencarian --}}
            <div id="prod-dropdown" class="absolute left-0 right-0 mt-1 bg-white border border-purple-200 rounded-2xl shadow-xl z-30 max-h-56 overflow-y-auto hidden">
                <div class="p-2 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-semibold bg-purple-50/50">
                    <span id="prod-dropdown-count">Pilih barang:</span>
                    <span class="text-[10px] text-purple-700">Tekan Enter untuk memilih</span>
                </div>
                <div id="prod-results-list" class="divide-y divide-slate-100"></div>
            </div>

            {{-- Badge Barang Terpilih --}}
            <div id="prod-selected-badge" class="mt-1.5 p-3 rounded-xl bg-purple-50/80 border border-purple-200 flex items-center justify-between gap-2" style="display:none">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-purple-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    <div class="truncate">
                        <div id="prod-selected-nama" class="font-extrabold text-xs text-purple-950 truncate"></div>
                        <div id="prod-selected-meta" class="text-[11px] text-purple-700 font-semibold"></div>
                    </div>
                </div>
                <button type="button" id="btn-ganti-prod" class="shrink-0 px-2.5 py-1 text-[11px] font-bold text-purple-700 hover:text-purple-900 bg-white border border-purple-200 rounded-lg hover:bg-purple-100 transition">
                    Ganti Barang
                </button>
            </div>
        </div>

        {{-- 2. PILIHAN VARIAN PINTAR --}}
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <label class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-purple-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 10 5-10 5L2 7l10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
                    <span>Pilih Varian yang Dikeluarkan:</span>
                    <span class="text-rose-500">*</span>
                </label>
                <span id="var-badge-info" class="text-[10px] font-bold text-purple-700"></span>
            </div>

            <div id="var-placeholder" class="text-xs text-slate-400 italic py-1 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                <span>Silakan cari dan pilih barang di atas terlebih dahulu.</span>
            </div>

            <div id="var-pills-list" class="flex flex-wrap gap-1.5" style="display:none"></div>

            <input type="hidden" name="variant_id" id="variant_id_val" required value="{{ old('variant_id') }}">
        </div>

        {{-- 3. JUMLAH & ALASAN --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-bold text-slate-700 flex items-center gap-1">
                        <svg class="w-4 h-4 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                        <span>Jumlah Keluar (Qty):</span>
                        <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-1">
                        <button type="button" class="btn-qty-quick px-2 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-red-50 hover:text-red-700 rounded transition text-slate-600 cursor-pointer" data-add="1">+1</button>
                        <button type="button" class="btn-qty-quick px-2 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-red-50 hover:text-red-700 rounded transition text-slate-600 cursor-pointer" data-add="5">+5</button>
                        <button type="button" class="btn-qty-quick px-2 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-red-50 hover:text-red-700 rounded transition text-slate-600 cursor-pointer" data-add="10">+10</button>
                    </div>
                </div>
                <input id="qty-input" name="qty" type="number" min="1" max="100000" placeholder="Kuantitas (pcs) *" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition" required value="{{ old('qty', 1) }}">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                    <span>Alasan Pengeluaran:</span>
                    <span class="text-rose-500">*</span>
                </label>
                <select name="alasan" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition cursor-pointer" required>
                    <option value="rusak" {{ old('alasan')==='rusak'?'selected':'' }}>Rusak / Cacat Pabrik / Pecah</option>
                    <option value="hilang" {{ old('alasan')==='hilang'?'selected':'' }}>Hilang / Selisih Fisik Gudang</option>
                    <option value="sample" {{ old('alasan')==='sample'?'selected':'' }}>Sample / Display / Promosi</option>
                    <option value="lainnya" {{ old('alasan')==='lainnya'?'selected':'' }}>Lainnya / Penyesuaian Khusus</option>
                </select>
            </div>
        </div>

        {{-- 4. CATATAN --}}
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
            <input name="catatan" placeholder="Contoh: Ditemukan retak saat packing order #1024" maxlength="200" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-purple-600 focus:border-purple-600 transition" value="{{ old('catatan') }}">
        </div>

        <button type="submit" class="w-full text-white font-extrabold py-3.5 rounded-2xl shadow-lg transition hover:opacity-95 text-xs tracking-wide cursor-pointer flex items-center justify-center gap-2" style="background:linear-gradient(90deg,#b45309,#ef4444)">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            <span>KELUARKAN STOK SEKARANG</span>
        </button>
    </form>
</div>

<script>
(function(){
    const PRODUCTS = @json($productsPayload);

    const prodCari = document.getElementById('prod-cari');
    const prodClearBtn = document.getElementById('prod-clear-btn');
    const prodDropdown = document.getElementById('prod-dropdown');
    const prodResultsList = document.getElementById('prod-results-list');
    const prodDropdownCount = document.getElementById('prod-dropdown-count');
    const prodSelectedBadge = document.getElementById('prod-selected-badge');
    const prodSelectedNama = document.getElementById('prod-selected-nama');
    const prodSelectedMeta = document.getElementById('prod-selected-meta');
    const btnGantiProd = document.getElementById('btn-ganti-prod');
    const prodInputWrap = document.querySelector('.prod-input-wrap');

    const varBadgeInfo = document.getElementById('var-badge-info');
    const varPlaceholder = document.getElementById('var-placeholder');
    const varPillsList = document.getElementById('var-pills-list');
    const variantIdVal = document.getElementById('variant_id_val');

    const qtyInput = document.getElementById('qty-input');
    const quickBtns = document.querySelectorAll('.btn-qty-quick');

    let focusedItemIndex = -1;

    function renderSearchResults(query) {
        const q = (query || '').trim().toLowerCase();
        const matched = PRODUCTS.filter(p => {
            if (!q) return true;
            if (p.nama.toLowerCase().includes(q)) return true;
            if (p.kategori && p.kategori.toLowerCase().includes(q)) return true;
            return p.variants && p.variants.some(v => (v.label && v.label.toLowerCase().includes(q)) || (v.warna && v.warna.toLowerCase().includes(q)));
        });

        prodResultsList.innerHTML = '';
        focusedItemIndex = -1;

        if (matched.length === 0) {
            prodDropdownCount.textContent = 'Tidak ada hasil';
            prodResultsList.innerHTML = '<div class="p-3 text-center text-xs text-slate-400">Barang tidak ditemukan.</div>';
            prodDropdown.classList.remove('hidden');
            return;
        }

        prodDropdownCount.textContent = matched.length + ' barang ditemukan' + (q ? ' untuk "' + q + '"' : '');

        matched.slice(0, 25).forEach((p, i) => {
            const itemEl = document.createElement('div');
            itemEl.className = 'prod-item px-3 py-2 text-xs hover:bg-purple-50 cursor-pointer flex items-center justify-between transition gap-2';
            itemEl.setAttribute('data-id', p.id);

            const varCount = p.variants ? p.variants.length : 0;
            itemEl.innerHTML = `
                <div class="truncate">
                    <div class="font-bold text-slate-900 truncate">${p.nama}</div>
                    <div class="text-[10px] text-slate-400 font-semibold">${p.kategori || 'Tumbler'} • ${varCount} varian</div>
                </div>
                <div class="shrink-0 flex items-center gap-1.5">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${p.stok > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-600 border border-red-200'}">
                        Sisa: ${p.stok}
                    </span>
                    <span class="text-purple-600 font-extrabold text-xs">&rsaquo;</span>
                </div>
            `;

            itemEl.addEventListener('click', () => selectProduct(p));
            prodResultsList.appendChild(itemEl);
        });

        prodDropdown.classList.remove('hidden');
    }

    function selectProduct(p) {
        prodSelectedNama.textContent = p.nama;
        const varCount = p.variants ? p.variants.length : 0;
        prodSelectedMeta.textContent = `Total Stok Saat Ini: ${p.stok} pcs • ${varCount} varian`;

        prodSelectedBadge.style.display = 'flex';
        prodInputWrap.style.display = 'none';
        prodDropdown.classList.add('hidden');
        prodClearBtn.style.display = 'none';

        setupVariants(p);
    }

    btnGantiProd.addEventListener('click', () => {
        prodSelectedBadge.style.display = 'none';
        prodInputWrap.style.display = 'block';
        prodCari.value = '';
        prodClearBtn.style.display = 'none';
        prodCari.focus();
        renderSearchResults('');
        resetVariants();
    });

    function setupVariants(p) {
        variantIdVal.value = '';
        varPillsList.innerHTML = '';
        const variants = p.variants || [];

        if (variants.length === 0) {
            varPlaceholder.style.display = 'flex';
            varPlaceholder.innerHTML = '<span class="text-red-600 font-bold">Produk ini tidak memiliki data varian aktif.</span>';
            varPillsList.style.display = 'none';
            varBadgeInfo.textContent = '';
            return;
        }

        varPlaceholder.style.display = 'none';
        varPillsList.style.display = 'flex';
        varBadgeInfo.textContent = variants.length + ' varian';

        variants.forEach((v, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'var-pill-btn px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-700 hover:border-purple-300 transition flex items-center gap-1.5 cursor-pointer';
            btn.setAttribute('data-id', v.id);
            btn.innerHTML = `
                <span class="var-dot w-2 h-2 rounded-full ${v.stok > 0 ? 'bg-emerald-400' : 'bg-red-400'}"></span>
                <span>${v.label}</span>
                <span class="text-[10px] text-slate-400 font-semibold">(sisa ${v.stok})</span>
            `;
            btn.addEventListener('click', () => selectVariant(v.id, btn, v.stok));
            varPillsList.appendChild(btn);

            // Auto select first variant if only 1
            if (variants.length === 1 && idx === 0) {
                selectVariant(v.id, btn, v.stok);
            }
        });
    }

    function selectVariant(vid, activeBtn, stok) {
        variantIdVal.value = vid;
        varPillsList.querySelectorAll('.var-pill-btn').forEach(btn => {
            btn.classList.remove('bg-purple-900', 'text-white', 'border-purple-900', 'shadow-xs');
            btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
        });
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
            activeBtn.classList.add('bg-purple-900', 'text-white', 'border-purple-900', 'shadow-xs');
        }

        if (stok <= 0) {
            alert('Perhatian: Varian ini tercatat memiliki sisa stok 0.');
        }
    }

    function resetVariants() {
        variantIdVal.value = '';
        varPillsList.innerHTML = '';
        varPillsList.style.display = 'none';
        varPlaceholder.style.display = 'flex';
        varPlaceholder.innerHTML = '<svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg><span>Silakan cari dan pilih barang di atas terlebih dahulu.</span>';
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

    prodCari.addEventListener('keydown', (e) => {
        const items = prodResultsList.querySelectorAll('.prod-item');
        if (!items.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            focusedItemIndex = Math.min(focusedItemIndex + 1, items.length - 1);
            updateFocus(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            focusedItemIndex = Math.max(focusedItemIndex - 1, 0);
            updateFocus(items);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (focusedItemIndex >= 0 && items[focusedItemIndex]) items[focusedItemIndex].click();
            else if (items.length > 0) items[0].click();
        } else if (e.key === 'Escape') {
            prodDropdown.classList.add('hidden');
        }
    });

    function updateFocus(items) {
        items.forEach((it, idx) => {
            if (idx === focusedItemIndex) {
                it.classList.add('bg-purple-100');
                it.scrollIntoView({ block: 'nearest' });
            } else {
                it.classList.remove('bg-purple-100');
            }
        });
    }

    quickBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const add = parseInt(btn.getAttribute('data-add'), 10) || 0;
            const cur = parseInt(qtyInput.value, 10) || 0;
            qtyInput.value = cur + add;
            qtyInput.focus();
        });
    });

    document.addEventListener('click', (e) => {
        const container = document.querySelector('.prod-search-container');
        if (container && prodDropdown && !container.contains(e.target)) {
            prodDropdown.classList.add('hidden');
        }
    });
})();
</script>
@endsection

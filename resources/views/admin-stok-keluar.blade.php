@extends('layouts.admin')
@section('title','Catat Barang Keluar')
@section('back', '/admin/mutasi')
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

<div class="flex items-center gap-2 mb-1">
    <div class="w-8 h-8 rounded-xl bg-red-100 text-red-700 flex items-center justify-center shrink-0">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
    </div>
    <h1 class="font-extrabold text-lg text-slate-900">Catat Keluar Manual</h1>
</div>
<div class="text-xs text-slate-500 mb-2">Rusak, hilang, atau sample &mdash; stok gudang langsung dipotong.</div>

<form method="POST" action="/admin/stok-keluar" class="glass rounded-3xl shadow-card p-4 space-y-3 text-sm" onsubmit="return confirm('Keluarkan stok barang ini? Tidak bisa dibatalkan.')">
    @csrf

    {{-- Cari & Pilih Barang --}}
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
            <input type="text" id="prod-cari" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-8 py-2 text-xs font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-600 focus:bg-white transition" placeholder="Ketik nama atau kode barang..." autocomplete="off">
            <button type="button" id="prod-clear-btn" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 text-xs font-bold" style="display:none">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div id="prod-dropdown" class="absolute left-0 right-0 mt-1 bg-white border border-purple-200 rounded-2xl shadow-xl z-30 max-h-52 overflow-y-auto hidden">
            <div class="p-2 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-semibold bg-purple-50/50">
                <span id="prod-dropdown-count">Pilih barang:</span>
            </div>
            <div id="prod-results-list" class="divide-y divide-slate-100"></div>
        </div>

        <div id="prod-selected-badge" class="mt-1.5 p-2.5 rounded-xl bg-purple-50/80 border border-purple-200 flex items-center justify-between gap-2" style="display:none">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-6 h-6 rounded-lg bg-purple-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
                <div class="truncate">
                    <div id="prod-selected-nama" class="font-extrabold text-xs text-purple-950 truncate"></div>
                    <div id="prod-selected-meta" class="text-[10px] text-purple-700 font-semibold"></div>
                </div>
            </div>
            <button type="button" id="btn-ganti-prod" class="shrink-0 px-2 py-1 text-[10px] font-bold text-purple-700 bg-white border border-purple-200 rounded-lg hover:bg-purple-100">
                Ganti
            </button>
        </div>
    </div>

    {{-- Pilih Varian --}}
    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
        <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-purple-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 10 5-10 5L2 7l10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
                <span>Pilih Varian:</span>
                <span class="text-rose-500">*</span>
            </label>
            <span id="var-badge-info" class="text-[10px] font-bold text-purple-700"></span>
        </div>

        <div id="var-placeholder" class="text-xs text-slate-400 italic py-1 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            <span>Pilih barang di atas terlebih dahulu.</span>
        </div>

        <div id="var-pills-list" class="flex flex-wrap gap-1" style="display:none"></div>
        <input type="hidden" name="variant_id" id="variant_id_val" required value="{{ old('variant_id') }}">
    </div>

    {{-- Jumlah & Alasan --}}
    <div class="space-y-2">
        <div>
            <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-bold text-slate-700 flex items-center gap-1">
                    <svg class="w-4 h-4 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                    <span>Jumlah Keluar:</span>
                    <span class="text-rose-500">*</span>
                </label>
                <div class="flex items-center gap-1">
                    <button type="button" class="btn-qty-quick px-1.5 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-red-50 rounded text-slate-600" data-add="1">+1</button>
                    <button type="button" class="btn-qty-quick px-1.5 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-red-50 rounded text-slate-600" data-add="5">+5</button>
                    <button type="button" class="btn-qty-quick px-1.5 py-0.5 text-[10px] font-bold bg-slate-100 hover:bg-red-50 rounded text-slate-600" data-add="10">+10</button>
                </div>
            </div>
            <input id="qty-input" name="qty" type="number" min="1" max="100000" placeholder="Qty *" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-red-500" required value="{{ old('qty', 1) }}">
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Keluar: <span class="text-rose-500">*</span></label>
            <select name="alasan" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-red-500" required>
                <option value="rusak" {{ old('alasan')==='rusak'?'selected':'' }}>Rusak / Cacat Pabrik / Pecah</option>
                <option value="hilang" {{ old('alasan')==='hilang'?'selected':'' }}>Hilang / Selisih Fisik Gudang</option>
                <option value="sample" {{ old('alasan')==='sample'?'selected':'' }}>Sample / Display / Promosi</option>
                <option value="lainnya" {{ old('alasan')==='lainnya'?'selected':'' }}>Lainnya / Penyesuaian</option>
            </select>
        </div>
    </div>

    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
        <input name="catatan" placeholder="Catatan singkat..." maxlength="200" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-purple-600" value="{{ old('catatan') }}">
    </div>

    <button type="submit" class="w-full text-white font-extrabold py-3 rounded-2xl shadow-md text-xs tracking-wide flex items-center justify-center gap-1.5" style="background:linear-gradient(90deg,#b45309,#ef4444)">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        <span>KELUARKAN STOK</span>
    </button>
</form>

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
                    <div class="text-[10px] text-slate-400">${p.kategori || 'Tumbler'} • ${varCount} varian</div>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${p.stok > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600'}">
                    Sisa ${p.stok}
                </span>
            `;
            itemEl.addEventListener('click', () => selectProduct(p));
            prodResultsList.appendChild(itemEl);
        });

        prodDropdown.classList.remove('hidden');
    }

    function selectProduct(p) {
        prodSelectedNama.textContent = p.nama;
        const varCount = p.variants ? p.variants.length : 0;
        prodSelectedMeta.textContent = `Sisa: ${p.stok} pcs • ${varCount} varian`;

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
            varPlaceholder.innerHTML = '<span class="text-red-600 font-bold">Produk tidak memiliki varian aktif.</span>';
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
            btn.className = 'var-pill-btn px-2.5 py-1 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-700';
            btn.innerHTML = `${v.label} <span class="text-[10px] text-slate-400">(${v.stok})</span>`;
            btn.addEventListener('click', () => selectVariant(v.id, btn));
            varPillsList.appendChild(btn);

            if (variants.length === 1 && idx === 0) {
                selectVariant(v.id, btn);
            }
        });
    }

    function selectVariant(vid, activeBtn) {
        variantIdVal.value = vid;
        varPillsList.querySelectorAll('.var-pill-btn').forEach(btn => {
            btn.classList.remove('bg-purple-900', 'text-white', 'border-purple-900');
            btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
        });
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
            activeBtn.classList.add('bg-purple-900', 'text-white', 'border-purple-900');
        }
    }

    function resetVariants() {
        variantIdVal.value = '';
        varPillsList.innerHTML = '';
        varPillsList.style.display = 'none';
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

    document.addEventListener('click', (e) => {
        const container = document.querySelector('.prod-search-container');
        if (container && prodDropdown && !container.contains(e.target)) {
            prodDropdown.classList.add('hidden');
        }
    });
})();
</script>
@endsection

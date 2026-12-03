@extends('layouts.web-gudang')
@section('title','QC Kedatangan '.$penerimaan->no_surat_jalan)
@section('content')

@php
    $sm = $penerimaan->statusMeta();
    $isBlind = (bool) $penerimaan->blind_count;
@endphp

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <a href="/gudang/penerimaan" class="text-xs font-extrabold text-emerald-700 hover:underline" style="text-decoration:none">← Kembali ke Daftar Kedatangan</a>
        <h1 class="font-extrabold text-2xl text-slate-900 mt-1 flex items-center gap-2.5 flex-wrap">
            <span>{{ $penerimaan->no_surat_jalan }}</span>
            <span class="px-3 py-1 rounded-full text-xs font-extrabold border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
            @if($isBlind)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-900 border border-emerald-300"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND COUNT</span></span>
            @endif
        </h1>
        <div class="text-xs text-slate-500 mt-1 space-y-1">
            <div>
                Supplier: <b class="text-slate-800">{{ $penerimaan->supplier ?: '-' }}</b>
                • PIC: <b class="text-slate-800">{{ $penerimaan->assignee->name ?? 'Semua Staff Gudang' }}</b>
            </div>
            <div class="flex items-center gap-3 flex-wrap">
                <span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>Dicatat Admin: <b class="text-slate-800">{{ $penerimaan->created_at->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->user->name ?? '-' }})</span>
                @if($penerimaan->verifier)
                    <span class="inline-flex items-center gap-1 text-emerald-700"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>Dicek Gudang: <b>{{ optional($penerimaan->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->verifier->name }})</span>
                @endif
                @if($penerimaan->approver && !$penerimaan->bisaDicekGudang())
                    <span class="inline-flex items-center gap-1 text-purple-700"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>Disetujui Admin: <b>{{ optional($penerimaan->approved_at)->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->approver->name }})</span>
                @endif
            </div>
        </div>
    </div>
</div>

@if($penerimaan->catatan_admin)
<div class="rounded-2xl bg-purple-50 border border-purple-200 p-4 mb-4 text-xs text-purple-900">
    <div class="font-extrabold uppercase text-[10px] tracking-wider text-purple-700 inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Instruksi Khusus dari Admin</span></div>
    <div class="mt-1 font-semibold text-sm">{{ $penerimaan->catatan_admin }}</div>
</div>
@endif

@if($penerimaan->status === 'hitung_ulang')
<div class="rounded-2xl bg-rose-50 border-2 border-rose-300 p-4 mb-4 text-xs text-rose-950">
    <div class="font-extrabold text-sm text-rose-800 inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
        <span>Permintaan Hitung Ulang dari Admin ({{ $penerimaan->approver->name ?? 'Admin' }})</span>
    </div>
    @if($penerimaan->catatan_acc)
        <div class="mt-1.5 font-semibold text-sm text-rose-900">{{ $penerimaan->catatan_acc }}</div>
    @endif
    <div class="mt-1 text-rose-700">Silakan periksa dan hitung ulang fisik barang dengan teliti, lalu kirim kembali laporan QC ke Admin untuk di-ACC.</div>
</div>
@endif

@if($penerimaan->bisaDicekGudang())
    @if($isBlind)
    {{-- MODE BLIND COUNT (ANTI-CURANG): ANGKA KLAIM TIDAK DIKIRIM KE HTML BROWSER --}}
    <div class="rounded-2xl bg-emerald-50 border-2 border-emerald-300 p-4 mb-4 text-xs text-emerald-950">
        <div class="font-extrabold text-sm inline-flex items-center gap-1.5"><svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>Mode Blind Count Aktif (Hitungan Fisik Murni)</span></div>
        <div class="mt-1 text-emerald-900 leading-relaxed">
            1. Jumlah klaim surat jalan <b>disembunyikan</b> oleh sistem. Hitung fisik barang secara nyata satu per satu.<br>
            2. Masukkan jumlah <b>Fisik Bagus</b>, <b>Fisik Rusak/Cacat</b>, dan <b>Salah Barang/Varian</b>. Sistem akan mencocokkan selisih kurang/lebih secara otomatis di server.<br>
            3. <b>WAJIB unggah foto bukti</b> jika ada barang <b>Rusak</b> atau <b>Salah</b>.
        </div>
    </div>

    <form method="POST" action="/gudang/penerimaan/{{ $penerimaan->id }}/verifikasi" enctype="multipart/form-data" id="form-qc-blind">
        @csrf
        <div class="space-y-4">
            @foreach($penerimaan->items as $idx => $it)
            <div class="qc-blind-row bg-white rounded-3xl shadow-card p-5 border border-slate-100" data-has-foto="{{ $it->foto_bukti ? '1' : '0' }}">
                <div class="flex items-start justify-between flex-wrap gap-3 pb-3 mb-3 border-b border-slate-100">
                    <div>
                        <div class="font-extrabold text-base text-slate-900">
                            {{ $idx + 1 }}. {{ $it->product->nama ?? 'Produk #'.$it->product_id }}
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                            @if($it->variant)
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold">{{ $it->variant->label() }}</span>
                                <span class="font-mono text-[11px] text-slate-400">SKU: {{ $it->variant->sku }}</span>
                            @endif
                            @if($it->product && !$it->product->is_active)
                                <span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 font-bold text-[10px]">DRAFT (Belum Tayang Katalog)</span>
                            @endif
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Hitung Fisik Nyata</span>
                    </span>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="block">
                        <span class="block text-[11px] font-extrabold text-emerald-700 mb-1">✓ Fisik Bagus (→ Stok Gudang) *</span>
                        <input type="number" min="0" name="hasil[{{ $it->id }}][lolos]" value="{{ old("hasil.{$it->id}.lolos") }}" placeholder="Ketik hasil hitung..." required
                               class="qcb-in qcb-lolos w-full border-2 border-emerald-300 rounded-xl px-3 py-2.5 text-center font-black text-emerald-900 bg-emerald-50/40">
                    </label>
                    <label class="block">
                        <span class="block text-[11px] font-extrabold text-rose-700 mb-1">✕ Fisik Rusak / Cacat</span>
                        <input type="number" min="0" name="hasil[{{ $it->id }}][rusak]" value="{{ old("hasil.{$it->id}.rusak", 0) }}"
                               class="qcb-in qcb-rusak w-full border border-slate-200 rounded-xl px-3 py-2.5 text-center font-bold text-rose-700">
                    </label>
                    <label class="block">
                        <span class="block text-[11px] font-extrabold text-purple-700 mb-1">⇄ Salah Barang / Varian</span>
                        <input type="number" min="0" name="hasil[{{ $it->id }}][salah]" value="{{ old("hasil.{$it->id}.salah", 0) }}"
                               class="qcb-in qcb-salah w-full border border-slate-200 rounded-xl px-3 py-2.5 text-center font-bold text-purple-700">
                    </label>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 mt-3 pt-3 border-t border-slate-100">
                    <label class="block">
                        <span class="block text-[11px] font-bold text-slate-500 mb-1">Catatan QC (opsional)</span>
                        <input type="text" name="hasil[{{ $it->id }}][catatan]" value="{{ old("hasil.{$it->id}.catatan") }}" maxlength="200" placeholder="Jelaskan kondisi barang bila ada cacat/salah..."
                               class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </label>
                    <label class="block">
                        <span class="foto-label block text-[11px] font-bold text-slate-500 mb-1">Foto Bukti (opsional bila semua bagus)</span>
                        <input type="file" name="foto_bukti[{{ $it->id }}]" accept="image/*" capture="environment" class="qcb-foto w-full text-xs border border-slate-200 rounded-xl px-2.5 py-1.5 bg-slate-50">
                        @if($it->foto_bukti)
                            <a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-emerald-700 underline">
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                                <span>Foto bukti sebelumnya tersimpan — Lihat ↗ (unggah baru hanya jika ingin mengganti)</span>
                            </a>
                        @endif
                    </label>
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-5 bg-white rounded-3xl shadow-card p-5 border border-emerald-200 flex items-center justify-between flex-wrap gap-4">
            <div class="text-xs text-slate-600">
                <b>Catatan:</b> Setelah dikirim, laporan QC akan dicocokkan otomatis dengan surat jalan Admin dan masuk tahap <b>Menunggu ACC Admin</b>. Stok baru bertambah ke <b>Stok Gudang Ready</b> setelah Admin ACC.
            </div>
            <button type="submit" class="px-6 py-3.5 rounded-2xl text-white font-extrabold text-sm shadow-md hover:opacity-95 cursor-pointer" style="background:linear-gradient(90deg,#059669,#0d9488)">
                Kirim Laporan QC ke Admin (Menunggu ACC) →
            </button>
        </div>
    </form>

    <script>
    (function() {
        function syncPhotoReq() {
            document.querySelectorAll('.qc-blind-row').forEach(row => {
                const rusak = parseInt(row.querySelector('.qcb-rusak').value, 10) || 0;
                const salah = parseInt(row.querySelector('.qcb-salah').value, 10) || 0;
                const foto = row.querySelector('.qcb-foto');
                const lbl = row.querySelector('.foto-label');
                const hasFoto = row.dataset.hasFoto === '1';
                const perluFoto = (rusak + salah) > 0;
                const wajib = perluFoto && !hasFoto;
                foto.required = wajib;
                if (wajib) {
                    lbl.innerHTML = '<span class="inline-flex items-center gap-1 text-rose-600 font-extrabold"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>FOTO BUKTI WAJIB (ada rusak/salah!) *</span></span>';
                    foto.classList.add('border-rose-400', 'bg-rose-50');
                } else if (perluFoto && hasFoto) {
                    lbl.innerHTML = '<span class="inline-flex items-center gap-1 text-emerald-700 font-extrabold"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>Foto bukti sebelumnya sudah tersimpan (opsional unggah pengganti)</span></span>';
                    foto.classList.remove('border-rose-400', 'bg-rose-50');
                } else {
                    lbl.textContent = 'Foto Bukti (opsional bila semua bagus)';
                    foto.classList.remove('border-rose-400', 'bg-rose-50');
                }
            });
        }
        document.querySelectorAll('.qcb-in').forEach(i => i.addEventListener('input', syncPhotoReq));
        document.getElementById('form-qc-blind')?.addEventListener('submit', e => {
            if (!confirm('Kirim laporan hitungan fisik QC ini ke Admin? Stok akan masuk ke Stok Gudang Ready setelah disetujui (ACC) Admin.')) e.preventDefault();
        });
        syncPhotoReq();
    })();
    </script>

    @else
    {{-- MODE NORMAL (ADMIN MATIKAN BLIND COUNT) --}}
    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 mb-4 text-xs text-emerald-900 flex items-center justify-between flex-wrap gap-3">
        <div>
            <div class="font-extrabold text-sm">Panduan Pengecekan Fisik (Mode Terbuka):</div>
            <div class="mt-0.5 text-emerald-800">
                1. Pastikan <b>Lolos + Rusak + Kurang + Salah = Klaim Surat Jalan</b> untuk setiap baris.<br>
                2. <b>WAJIB unggah foto bukti</b> jika ada barang <b>Rusak</b> atau <b>Salah</b>.
                @if($penerimaan->foto_surat_jalan)
                    <br>3. <a href="/storage/{{ $penerimaan->foto_surat_jalan }}" target="_blank" class="inline-flex items-center gap-1 font-extrabold underline"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg><span>Lihat Foto Surat Jalan Asli ↗</span></a>
                @endif
            </div>
        </div>
        <button type="button" id="btn-semua-sesuai" class="px-4 py-2.5 rounded-2xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold text-xs shadow-sm cursor-pointer">
            ✓ Set Semua 100% Sesuai
        </button>
    </div>

    <form method="POST" action="/gudang/penerimaan/{{ $penerimaan->id }}/verifikasi" enctype="multipart/form-data" id="form-qc-gudang">
        @csrf
        <div class="space-y-4">
            @foreach($penerimaan->items as $idx => $it)
            @php
                $vLolos = old("hasil.{$it->id}.lolos", $it->qty_klaim);
                $vRusak = old("hasil.{$it->id}.rusak", 0);
                $vKurang = old("hasil.{$it->id}.kurang", 0);
                $vSalah = old("hasil.{$it->id}.salah", 0);
                $vLebih = old("hasil.{$it->id}.lebih", 0);
                $vCat = old("hasil.{$it->id}.catatan", '');
            @endphp
            <div class="qc-row bg-white rounded-3xl shadow-card p-5 border border-slate-100" data-klaim="{{ $it->qty_klaim }}" data-has-foto="{{ $it->foto_bukti ? '1' : '0' }}">
                <div class="flex items-start justify-between flex-wrap gap-3 pb-3 mb-3 border-b border-slate-100">
                    <div>
                        <div class="font-extrabold text-base text-slate-900">{{ $idx + 1 }}. {{ $it->product->nama ?? 'Produk #'.$it->product_id }}</div>
                        <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                            @if($it->variant)
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold">{{ $it->variant->label() }}</span>
                                <span class="font-mono text-[11px] text-slate-400">SKU: {{ $it->variant->sku }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <div class="text-[10px] font-extrabold uppercase text-slate-400">Klaim Surat Jalan</div>
                            <div class="text-xl font-black text-slate-900">{{ $it->qty_klaim }} <span class="text-xs font-bold text-slate-500">pcs</span></div>
                        </div>
                        <div class="qc-status-pill px-3 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-100 text-emerald-800">
                            ✓ Pas ({{ $it->qty_klaim }}/{{ $it->qty_klaim }})
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 grid-cols-2 sm:grid-cols-5">
                    <label class="block"><span class="block text-[11px] font-extrabold text-emerald-700 mb-1">✓ Lolos (→ Gudang)</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][lolos]" value="{{ $vLolos }}" required class="qc-input qc-lolos w-full border border-emerald-300 rounded-xl px-3 py-2 text-center font-black text-emerald-900 bg-emerald-50/40"></label>
                    <label class="block"><span class="block text-[11px] font-extrabold text-rose-700 mb-1">✕ Rusak / Cacat</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][rusak]" value="{{ $vRusak }}" class="qc-input qc-rusak w-full border border-slate-200 rounded-xl px-3 py-2 text-center font-bold text-rose-700"></label>
                    <label class="block"><span class="block text-[11px] font-extrabold text-amber-700 mb-1">− Kurang Kirim</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][kurang]" value="{{ $vKurang }}" class="qc-input qc-kurang w-full border border-slate-200 rounded-xl px-3 py-2 text-center font-bold text-amber-700"></label>
                    <label class="block"><span class="block text-[11px] font-extrabold text-purple-700 mb-1">⇄ Salah Barang</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][salah]" value="{{ $vSalah }}" class="qc-input qc-salah w-full border border-slate-200 rounded-xl px-3 py-2 text-center font-bold text-purple-700"></label>
                    <label class="block col-span-2 sm:col-span-1"><span class="block text-[11px] font-extrabold text-sky-700 mb-1">+ Lebih Kirim</span><input type="number" min="0" name="hasil[{{ $it->id }}][lebih]" value="{{ $vLebih }}" class="qc-input qc-lebih w-full border border-slate-200 rounded-xl px-3 py-2 text-center font-bold text-sky-700"></label>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 mt-3 pt-3 border-t border-slate-100">
                    <label class="block"><span class="block text-[11px] font-bold text-slate-500 mb-1">Catatan QC (opsional)</span><input type="text" name="hasil[{{ $it->id }}][catatan]" value="{{ $vCat }}" maxlength="200" placeholder="Keterangan jika ada cacat/selisih..." class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs"></label>
                    <label class="block"><span class="foto-label-n block text-[11px] font-bold text-slate-500 mb-1">Foto Bukti (wajib bila ada rusak/salah)</span><input type="file" name="foto_bukti[{{ $it->id }}]" accept="image/*" capture="environment" class="qc-foto-n w-full text-xs border border-slate-200 rounded-xl px-2.5 py-1.5 bg-slate-50">@if($it->foto_bukti)<a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-emerald-700 underline"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Foto bukti sebelumnya tersimpan — Lihat ↗ (unggah baru untuk mengganti)</span></a>@endif</label>
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-5 bg-white rounded-3xl shadow-card p-5 border border-emerald-200 flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center gap-5 flex-wrap text-xs">
                <div><div class="text-slate-400 font-bold uppercase text-[10px]">Total Lolos (Usulan)</div><div class="text-xl font-black text-emerald-700"><span id="sum-lolos">0</span> pcs</div></div>
                <div><div class="text-slate-400 font-bold uppercase text-[10px]">Total Bermasalah / Selisih</div><div class="text-xl font-black text-rose-600"><span id="sum-masalah">0</span> pcs</div></div>
                <div><div class="text-slate-400 font-bold uppercase text-[10px]">Kelebihan Kirim</div><div class="text-xl font-black text-sky-700">+<span id="sum-lebih">0</span> pcs</div></div>
            </div>
            <button type="submit" id="btn-submit-qc" class="px-6 py-3.5 rounded-2xl text-white font-extrabold text-sm shadow-md hover:opacity-95 cursor-pointer" style="background:linear-gradient(90deg,#059669,#0d9488)">
                Kirim Laporan QC ke Admin (Menunggu ACC) →
            </button>
        </div>
    </form>

    <script>
    (function() {
        const rows = Array.from(document.querySelectorAll('.qc-row'));
        const btnSubmit = document.getElementById('btn-submit-qc');
        function recalc() {
            let allValid = true, tLolos = 0, tMasalah = 0, tLebih = 0;
            rows.forEach(row => {
                const klaim = parseInt(row.dataset.klaim, 10) || 0;
                const lolos = parseInt(row.querySelector('.qc-lolos').value, 10) || 0;
                const rusak = parseInt(row.querySelector('.qc-rusak').value, 10) || 0;
                const kurang = parseInt(row.querySelector('.qc-kurang').value, 10) || 0;
                const salah = parseInt(row.querySelector('.qc-salah').value, 10) || 0;
                const lebih = parseInt(row.querySelector('.qc-lebih').value, 10) || 0;
                const sum = lolos + rusak + kurang + salah;
                tLolos += lolos; tMasalah += (rusak + kurang + salah); tLebih += lebih;

                const foto = row.querySelector('.qc-foto-n');
                const flbl = row.querySelector('.foto-label-n');
                const hasFoto = row.dataset.hasFoto === '1';
                const perluFoto = (rusak + salah) > 0;
                const wajib = perluFoto && !hasFoto;
                foto.required = wajib;
                flbl.innerHTML = wajib
                    ? '<span class="inline-flex items-center gap-1 text-rose-600 font-extrabold"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>FOTO BUKTI WAJIB (ada rusak/salah!) *</span></span>'
                    : (perluFoto && hasFoto
                        ? '<span class="inline-flex items-center gap-1 text-emerald-700 font-extrabold"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>Foto bukti sebelumnya tersimpan (opsional unggah pengganti)</span></span>'
                        : 'Foto Bukti (wajib bila ada rusak/salah)');

                const pill = row.querySelector('.qc-status-pill');
                if (sum === klaim) {
                    pill.className = 'qc-status-pill px-3 py-1.5 rounded-xl text-xs font-extrabold ' + (rusak+kurang+salah===0 && lebih===0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800');
                    pill.textContent = (rusak+kurang+salah===0 && lebih===0 ? 'Sesuai ' : 'Ada Selisih/Masalah ') + '(' + sum + '/' + klaim + ')';
                } else {
                    allValid = false;
                    pill.className = 'qc-status-pill px-3 py-1.5 rounded-xl text-xs font-extrabold bg-rose-100 text-rose-800';
                    pill.textContent = 'Total ' + sum + ' ≠ Klaim ' + klaim;
                }
            });
            document.getElementById('sum-lolos').textContent = tLolos;
            document.getElementById('sum-masalah').textContent = tMasalah;
            document.getElementById('sum-lebih').textContent = tLebih;
            btnSubmit.disabled = !allValid;
            btnSubmit.style.opacity = allValid ? '1' : '0.45';
        }
        document.querySelectorAll('.qc-input').forEach(inp => inp.addEventListener('input', recalc));
        document.getElementById('btn-semua-sesuai')?.addEventListener('click', () => {
            rows.forEach(row => {
                row.querySelector('.qc-lolos').value = row.dataset.klaim;
                row.querySelector('.qc-rusak').value = 0;
                row.querySelector('.qc-kurang').value = 0;
                row.querySelector('.qc-salah').value = 0;
                row.querySelector('.qc-lebih').value = 0;
            });
            recalc();
        });
        document.getElementById('form-qc-gudang')?.addEventListener('submit', e => {
            if (!confirm('Kirim laporan hasil QC ini ke Admin? Stok baru masuk ke Stok Gudang Ready setelah disetujui (ACC) Admin.')) e.preventDefault();
        });
        recalc();
    })();
    </script>
    @endif

@else
{{-- RINGKASAN HASIL QC (MENUNGGU ACC / SUDAH DI-ACC ADMIN) --}}
@if($penerimaan->menungguAcc())
<div class="rounded-2xl bg-amber-50 border-2 border-amber-300 p-4 mb-4 text-xs text-amber-950 flex items-start gap-3">
    <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    </span>
    <div>
        <div class="font-extrabold text-sm text-amber-900">Laporan QC Terkirim — Menunggu ACC Admin</div>
        <div class="mt-0.5 text-amber-800 leading-relaxed">
            Hasil pengecekan fisik sudah dikirim ke Admin. Barang lolos (<b>{{ $penerimaan->items->sum('qty_lolos') }} pcs</b>) <b>belum masuk</b> ke Stok Gudang Ready sampai Admin menekan tombol <b>ACC</b>. Bila Admin meminta hitung ulang, surat jalan ini akan muncul kembali di antrean Anda.
        </div>
    </div>
</div>
@else
<div class="rounded-2xl {{ $penerimaan->status === 'diverifikasi' ? 'bg-emerald-50 border-emerald-200 text-emerald-950' : ($penerimaan->status === 'ditolak' ? 'bg-rose-50 border-rose-200 text-rose-950' : 'bg-amber-50 border-amber-200 text-amber-950') }} border p-4 mb-4 text-xs flex items-start gap-3">
    <span class="w-9 h-9 rounded-xl {{ $penerimaan->status === 'diverifikasi' ? 'bg-emerald-100 text-emerald-800' : ($penerimaan->status === 'ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }} flex items-center justify-center shrink-0">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
    </span>
    <div>
        <div class="font-extrabold text-sm">Laporan QC Telah Disetujui (ACC) Admin</div>
        <div class="mt-0.5 leading-relaxed">
            Disahkan oleh <b>{{ $penerimaan->approver->name ?? 'Admin' }}</b>
            @if($penerimaan->approved_at) pada <b>{{ $penerimaan->approved_at->format('d M Y, H:i') }} WIB</b>@endif.
            Sebanyak <b>{{ $penerimaan->items->sum('qty_lolos') }} pcs</b> telah resmi masuk ke <b>Stok Gudang Ready</b> dan siap dirilis Admin ke katalog pembeli.
        </div>
        @if($penerimaan->catatan_acc)
            <div class="mt-1.5 font-semibold">Catatan ACC Admin: {{ $penerimaan->catatan_acc }}</div>
        @endif
    </div>
</div>
@endif

<div class="bg-white rounded-3xl shadow-card overflow-x-auto border border-slate-100">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
                <th class="px-4 py-3">Barang & Varian</th>
                <th class="px-3 py-3 text-center">Klaim</th>
                <th class="px-3 py-3 text-center text-emerald-700">Lolos → Gudang</th>
                <th class="px-3 py-3 text-center text-rose-700">Rusak</th>
                <th class="px-3 py-3 text-center text-amber-700">Kurang</th>
                <th class="px-3 py-3 text-center text-purple-700">Salah</th>
                <th class="px-3 py-3 text-center text-sky-700">Lebih</th>
                <th class="px-4 py-3">Catatan & Bukti</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($penerimaan->items as $it)
            <tr>
                <td class="px-4 py-3">
                    <div class="font-bold text-slate-900 text-xs">{{ $it->product->nama ?? 'Produk' }}</div>
                    @if($it->variant)<div class="text-[11px] text-slate-500">{{ $it->variant->label() }}</div>@endif
                </td>
                <td class="px-3 py-3 text-center font-bold">{{ $it->qty_klaim }}</td>
                <td class="px-3 py-3 text-center font-black text-emerald-700">{{ $it->qty_lolos }}</td>
                <td class="px-3 py-3 text-center font-bold {{ $it->qty_rusak > 0 ? 'text-rose-600' : 'text-slate-300' }}">{{ $it->qty_rusak }}</td>
                <td class="px-3 py-3 text-center font-bold {{ $it->qty_kurang > 0 ? 'text-amber-600' : 'text-slate-300' }}">{{ $it->qty_kurang }}</td>
                <td class="px-3 py-3 text-center font-bold {{ $it->qty_salah > 0 ? 'text-purple-600' : 'text-slate-300' }}">{{ $it->qty_salah }}</td>
                <td class="px-3 py-3 text-center font-bold {{ $it->qty_lebih > 0 ? 'text-sky-600' : 'text-slate-300' }}">{{ $it->qty_lebih > 0 ? '+'.$it->qty_lebih : 0 }}</td>
                <td class="px-4 py-3 text-xs text-slate-600">
                    <div>{{ $it->catatan ?: '-' }}</div>
                    @if($it->foto_bukti)
                        <a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-emerald-700 font-bold underline"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Lihat Foto Bukti ↗</span></a>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection

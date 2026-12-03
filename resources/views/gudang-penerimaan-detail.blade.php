@extends('layouts.gudang')
@section('title','QC '.$penerimaan->no_surat_jalan)
@section('back','/gudang/penerimaan')
@section('content')

@php $sm = $penerimaan->statusMeta(); $isBlind = (bool) $penerimaan->blind_count; @endphp

<div class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 mb-3">
    <div class="flex items-start justify-between gap-2">
        <div>
            <div class="font-extrabold text-base text-slate-900">{{ $penerimaan->no_surat_jalan }}</div>
            <div class="text-xs text-slate-500">Supplier: <b>{{ $penerimaan->supplier ?: '-' }}</b> • PIC: <b>{{ $penerimaan->assignee->name ?? 'Semua' }}</b></div>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border shrink-0 {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
    </div>
    @if($isBlind)<div class="mt-1"><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-900"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND COUNT</span></span></div>@endif
    <div class="text-[11px] text-slate-400 mt-1 space-y-0.5">
        <div class="flex items-center gap-1"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Dicatat: {{ $penerimaan->created_at->format('d M Y, H:i') }} WIB ({{ $penerimaan->user->name ?? '-' }})</span></div>
        @if($penerimaan->verifier)<div class="flex items-center gap-1 text-emerald-700"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>QC: {{ optional($penerimaan->verified_at)->format('d M Y, H:i') }} WIB ({{ $penerimaan->verifier->name }})</span></div>@endif
        @if($penerimaan->approver && !$penerimaan->bisaDicekGudang())<div class="flex items-center gap-1 text-purple-700"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg><span>ACC Admin: {{ optional($penerimaan->approved_at)->format('d M Y, H:i') }} WIB ({{ $penerimaan->approver->name }})</span></div>@endif
    </div>
</div>

@if($penerimaan->catatan_admin)
<div class="rounded-2xl bg-purple-50 border border-purple-200 p-3 mb-3 text-xs text-purple-900 flex items-start gap-1.5">
    <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <div><b>Instruksi Admin:</b> {{ $penerimaan->catatan_admin }}</div>
</div>
@endif

@if($penerimaan->status === 'hitung_ulang')
<div class="rounded-2xl bg-rose-50 border-2 border-rose-300 p-3 mb-3 text-xs text-rose-950">
    <div class="font-extrabold text-rose-800 inline-flex items-center gap-1">
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
        <span>Diminta Hitung Ulang oleh Admin</span>
    </div>
    @if($penerimaan->catatan_acc)<div class="mt-1 font-semibold text-rose-900">{{ $penerimaan->catatan_acc }}</div>@endif
</div>
@endif

@if($penerimaan->bisaDicekGudang())
    @if($isBlind)
    <div class="rounded-2xl bg-emerald-50 border border-emerald-300 p-3 mb-3 text-[11px] text-emerald-950 flex items-start gap-1.5">
        <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <div><b>Mode Blind Count:</b> Angka surat jalan disembunyikan. Hitung fisik nyata barangnya. <b>Foto bukti WAJIB</b> jika ada Rusak/Salah!</div>
    </div>

    <form method="POST" action="/gudang/penerimaan/{{ $penerimaan->id }}/verifikasi" enctype="multipart/form-data" id="form-qc-bm" class="space-y-3">
        @csrf
        @foreach($penerimaan->items as $idx => $it)
        <div class="qbm-row bg-white rounded-2xl shadow-card p-3.5 border border-slate-100" data-has-foto="{{ $it->foto_bukti ? '1' : '0' }}">
            <div class="font-extrabold text-xs text-slate-900">{{ $idx + 1 }}. {{ $it->product->nama ?? 'Produk' }}</div>
            @if($it->variant)<div class="text-[11px] text-slate-500 mb-2">{{ $it->variant->label() }}</div>@endif

            <div class="grid grid-cols-3 gap-2 text-xs">
                <label>
                    <span class="text-[10px] font-extrabold text-emerald-700">Bagus *</span>
                    <input type="number" min="0" name="hasil[{{ $it->id }}][lolos]" value="{{ old("hasil.{$it->id}.lolos") }}" placeholder="Hitung..." required class="qbm-in w-full border-2 border-emerald-300 rounded-xl px-2 py-2 text-center font-black">
                </label>
                <label>
                    <span class="text-[10px] font-extrabold text-rose-700">Rusak</span>
                    <input type="number" min="0" name="hasil[{{ $it->id }}][rusak]" value="{{ old("hasil.{$it->id}.rusak", 0) }}" class="qbm-in qbm-rusak w-full border border-slate-200 rounded-xl px-2 py-2 text-center font-bold">
                </label>
                <label>
                    <span class="text-[10px] font-extrabold text-purple-700">Salah</span>
                    <input type="number" min="0" name="hasil[{{ $it->id }}][salah]" value="{{ old("hasil.{$it->id}.salah", 0) }}" class="qbm-in qbm-salah w-full border border-slate-200 rounded-xl px-2 py-2 text-center font-bold">
                </label>
            </div>
            <input type="text" name="hasil[{{ $it->id }}][catatan]" value="{{ old("hasil.{$it->id}.catatan") }}" placeholder="Catatan (jika ada rusak/salah)..." class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs mt-2">
            <div class="mt-2">
                <label class="qbm-flbl text-[10px] font-bold text-slate-500 block mb-0.5">Foto Bukti (wajib bila rusak/salah)</label>
                <input type="file" name="foto_bukti[{{ $it->id }}]" accept="image/*" capture="environment" class="qbm-foto w-full text-[11px]">
                @if($it->foto_bukti)
                    <a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[10px] font-bold text-emerald-700 underline">Foto sebelumnya tersimpan — Lihat ↗ (unggah baru untuk mengganti)</a>
                @endif
            </div>
        </div>
        @endforeach

        <button type="submit" class="w-full py-3.5 rounded-2xl text-white font-extrabold text-sm shadow-md" style="background:linear-gradient(90deg,#059669,#0d9488)">
            Kirim Laporan QC ke Admin →
        </button>
    </form>

    <script>
    (function() {
        function syncM() {
            document.querySelectorAll('.qbm-row').forEach(r => {
                const perlu = ((parseInt(r.querySelector('.qbm-rusak').value, 10) || 0) + (parseInt(r.querySelector('.qbm-salah').value, 10) || 0)) > 0;
                const hasFoto = r.dataset.hasFoto === '1';
                const w = perlu && !hasFoto;
                r.querySelector('.qbm-foto').required = w;
                r.querySelector('.qbm-flbl').innerHTML = w
                    ? '<span class="inline-flex items-center gap-1 text-rose-600 font-extrabold"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>FOTO BUKTI WAJIB *</span></span>'
                    : (perlu && hasFoto
                        ? '<span class="inline-flex items-center gap-1 text-emerald-700 font-extrabold"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>Foto bukti sebelumnya tersimpan</span></span>'
                        : 'Foto Bukti (wajib bila rusak/salah)');
            });
        }
        document.querySelectorAll('.qbm-in').forEach(i => i.addEventListener('input', syncM));
        document.getElementById('form-qc-bm')?.addEventListener('submit', e => { if (!confirm('Kirim laporan QC ke Admin? Stok baru masuk ke gudang setelah di-ACC Admin.')) e.preventDefault(); });
        syncM();
    })();
    </script>
    @else
    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3 mb-3 text-[11px] text-emerald-900">
        <b>Aturan QC:</b> Lolos + Rusak + Kurang + Salah = Klaim. <b>Foto bukti WAJIB</b> bila ada Rusak/Salah.
        <button type="button" id="btn-semua-sesuai-m" class="mt-2 w-full py-2 rounded-xl bg-emerald-700 text-white font-extrabold text-xs">✓ Set Semua 100% Sesuai</button>
    </div>

    <form method="POST" action="/gudang/penerimaan/{{ $penerimaan->id }}/verifikasi" enctype="multipart/form-data" id="form-qc-m" class="space-y-3">
        @csrf
        @foreach($penerimaan->items as $idx => $it)
        <div class="qc-row-m bg-white rounded-2xl shadow-card p-3.5 border border-slate-100" data-klaim="{{ $it->qty_klaim }}" data-has-foto="{{ $it->foto_bukti ? '1' : '0' }}">
            <div class="flex items-start justify-between gap-2 mb-2">
                <div>
                    <div class="font-extrabold text-xs text-slate-900">{{ $idx + 1 }}. {{ $it->product->nama ?? 'Produk' }}</div>
                    @if($it->variant)<div class="text-[11px] text-slate-500">{{ $it->variant->label() }}</div>@endif
                </div>
                <div class="text-right shrink-0"><div class="text-[10px] text-slate-400 font-bold">Klaim</div><div class="font-black text-base text-slate-900">{{ $it->qty_klaim }}</div></div>
            </div>
            <div class="qc-pill-m text-[11px] font-extrabold px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 inline-block mb-2">✓ Sesuai</div>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <label><span class="text-[10px] font-extrabold text-emerald-700">Lolos</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][lolos]" value="{{ old("hasil.{$it->id}.lolos", $it->qty_klaim) }}" class="qm-in qm-lolos w-full border border-emerald-300 rounded-xl px-2 py-1.5 text-center font-black"></label>
                <label><span class="text-[10px] font-extrabold text-rose-700">Rusak</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][rusak]" value="{{ old("hasil.{$it->id}.rusak", 0) }}" class="qm-in qm-rusak w-full border border-slate-200 rounded-xl px-2 py-1.5 text-center font-bold"></label>
                <label><span class="text-[10px] font-extrabold text-amber-700">Kurang</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][kurang]" value="{{ old("hasil.{$it->id}.kurang", 0) }}" class="qm-in qm-kurang w-full border border-slate-200 rounded-xl px-2 py-1.5 text-center font-bold"></label>
                <label><span class="text-[10px] font-extrabold text-purple-700">Salah</span><input type="number" min="0" max="{{ $it->qty_klaim }}" name="hasil[{{ $it->id }}][salah]" value="{{ old("hasil.{$it->id}.salah", 0) }}" class="qm-in qm-salah w-full border border-slate-200 rounded-xl px-2 py-1.5 text-center font-bold"></label>
                <label><span class="text-[10px] font-extrabold text-sky-700">+Lebih</span><input type="number" min="0" name="hasil[{{ $it->id }}][lebih]" value="{{ old("hasil.{$it->id}.lebih", 0) }}" class="qm-in qm-lebih w-full border border-slate-200 rounded-xl px-2 py-1.5 text-center font-bold"></label>
            </div>
            <input type="text" name="hasil[{{ $it->id }}][catatan]" value="{{ old("hasil.{$it->id}.catatan") }}" placeholder="Catatan (jika ada rusak/salah)..." class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs mt-2">
            <div class="mt-2">
                <label class="qm-flbl text-[10px] font-bold text-slate-500 block mb-0.5">Foto Bukti (wajib bila rusak/salah)</label>
                <input type="file" name="foto_bukti[{{ $it->id }}]" accept="image/*" capture="environment" class="qm-foto w-full text-[11px]">
                @if($it->foto_bukti)
                    <a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[10px] font-bold text-emerald-700 underline">Foto sebelumnya tersimpan — Lihat ↗ (unggah baru untuk mengganti)</a>
                @endif
            </div>
        </div>
        @endforeach
        <button type="submit" id="btn-submit-qcm" class="w-full py-3.5 rounded-2xl text-white font-extrabold text-sm shadow-md" style="background:linear-gradient(90deg,#059669,#0d9488)">Kirim Laporan QC ke Admin →</button>
    </form>

    <script>
    (function() {
        const rows = Array.from(document.querySelectorAll('.qc-row-m'));
        const btn = document.getElementById('btn-submit-qcm');
        function recalcM() {
            let ok = true;
            rows.forEach(r => {
                const k = parseInt(r.dataset.klaim, 10) || 0;
                const l = parseInt(r.querySelector('.qm-lolos').value, 10) || 0;
                const ru = parseInt(r.querySelector('.qm-rusak').value, 10) || 0;
                const ku = parseInt(r.querySelector('.qm-kurang').value, 10) || 0;
                const sa = parseInt(r.querySelector('.qm-salah').value, 10) || 0;
                const sum = l + ru + ku + sa;
                const perlu = (ru + sa) > 0;
                const hasFoto = r.dataset.hasFoto === '1';
                const w = perlu && !hasFoto;
                r.querySelector('.qm-foto').required = w;
                r.querySelector('.qm-flbl').innerHTML = w
                    ? '<span class="inline-flex items-center gap-1 text-rose-600 font-extrabold"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>FOTO BUKTI WAJIB *</span></span>'
                    : (perlu && hasFoto
                        ? '<span class="inline-flex items-center gap-1 text-emerald-700 font-extrabold"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>Foto bukti sebelumnya tersimpan</span></span>'
                        : 'Foto Bukti (wajib bila rusak/salah)');
                const pill = r.querySelector('.qc-pill-m');
                if (sum === k) {
                    pill.className = 'qc-pill-m text-[11px] font-extrabold px-2.5 py-1 rounded-lg inline-block mb-2 ' + (ru+ku+sa===0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800');
                    pill.textContent = (ru+ku+sa===0 ? 'Sesuai ' : 'Ada Masalah ') + '(' + sum + '/' + k + ')';
                } else {
                    ok = false;
                    pill.className = 'qc-pill-m text-[11px] font-extrabold px-2.5 py-1 rounded-lg inline-block mb-2 bg-rose-100 text-rose-800';
                    pill.textContent = 'Total ' + sum + ' ≠ Klaim ' + k;
                }
            });
            btn.disabled = !ok;
            btn.style.opacity = ok ? '1' : '0.45';
        }
        document.querySelectorAll('.qm-in').forEach(i => i.addEventListener('input', recalcM));
        document.getElementById('btn-semua-sesuai-m')?.addEventListener('click', () => {
            rows.forEach(r => { r.querySelector('.qm-lolos').value = r.dataset.klaim; r.querySelector('.qm-rusak').value = 0; r.querySelector('.qm-kurang').value = 0; r.querySelector('.qm-salah').value = 0; r.querySelector('.qm-lebih').value = 0; });
            recalcM();
        });
        document.getElementById('form-qc-m')?.addEventListener('submit', e => { if (!confirm('Kirim laporan QC ke Admin? Stok baru masuk ke gudang setelah di-ACC Admin.')) e.preventDefault(); });
        recalcM();
    })();
    </script>
    @endif
@else
@if($penerimaan->menungguAcc())
<div class="rounded-2xl bg-amber-50 border-2 border-amber-300 p-3 mb-3 text-xs text-amber-950">
    <div class="font-extrabold text-amber-900 inline-flex items-center gap-1">
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span>Menunggu ACC Admin</span>
    </div>
    <div class="mt-1 text-[11px] text-amber-800">Laporan QC sudah dikirim ke Admin. Barang lolos ({{ $penerimaan->items->sum('qty_lolos') }} pcs) akan masuk Stok Gudang Ready setelah disetujui Admin.</div>
</div>
@else
<div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3 mb-3 text-xs text-emerald-950">
    <div class="font-extrabold text-emerald-900 inline-flex items-center gap-1">
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
        <span>Disetujui Admin ({{ $penerimaan->approver->name ?? 'Admin' }})</span>
    </div>
    <div class="mt-0.5 text-[11px] text-emerald-800">{{ $penerimaan->items->sum('qty_lolos') }} pcs telah masuk ke Stok Gudang Ready.</div>
    @if($penerimaan->catatan_acc)<div class="mt-1 text-[11px] font-semibold text-slate-700">Catatan ACC: {{ $penerimaan->catatan_acc }}</div>@endif
</div>
@endif
<div class="space-y-2.5">
    @foreach($penerimaan->items as $it)
    <div class="bg-white rounded-2xl shadow-card p-3.5 border border-slate-100 text-xs">
        <div class="font-extrabold text-slate-900">{{ $it->product->nama ?? 'Produk' }}</div>
        @if($it->variant)<div class="text-[11px] text-slate-500">{{ $it->variant->label() }}</div>@endif
        <div class="grid grid-cols-3 gap-1.5 mt-2 text-center text-[11px]">
            <div class="bg-slate-50 rounded-xl p-1.5"><span class="text-slate-400 block">Klaim</span><b>{{ $it->qty_klaim }}</b></div>
            <div class="bg-emerald-50 rounded-xl p-1.5"><span class="text-emerald-700 block">Lolos</span><b class="text-emerald-800">{{ $it->qty_lolos }}</b></div>
            <div class="bg-rose-50 rounded-xl p-1.5"><span class="text-rose-700 block">Masalah</span><b class="text-rose-800">{{ $it->totalBermasalah() }}</b></div>
        </div>
        @if($it->totalBermasalah() > 0 || $it->qty_lebih > 0)
        <div class="mt-1.5 text-[11px] text-slate-600">Rincian: Rusak {{ $it->qty_rusak }} • Kurang {{ $it->qty_kurang }} • Salah {{ $it->qty_salah }} • Lebih +{{ $it->qty_lebih }}</div>
        @endif
        @if($it->catatan)<div class="mt-1 text-[11px] text-slate-500">Catatan: {{ $it->catatan }}</div>@endif
        @if($it->foto_bukti)<a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-emerald-700 font-bold underline"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Lihat Foto Bukti ↗</span></a>@endif
    </div>
    @endforeach
</div>
@endif
@endsection

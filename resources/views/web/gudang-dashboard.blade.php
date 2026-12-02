@extends('layouts.web-gudang')
@section('title','Dashboard Gudang')
@section('content')

<div class="flex items-center justify-between flex-wrap gap-3 mb-5">
    <div>
        <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>
            </span>
            <span>Dashboard Operasional Gudang</span>
        </h1>
        <p class="text-xs text-slate-500 mt-1">Hasil pengecekan fisik (QC) dikirim ke Admin. Setelah di-ACC Admin, barang bagus otomatis masuk ke <b>Stok Gudang Ready</b> dan siap dirilis ke katalog.</p>
    </div>
    <div class="flex gap-2">
        <a href="/gudang/penerimaan?tab=menunggu" class="px-4 py-2.5 rounded-2xl text-xs font-extrabold text-white shadow-sm" style="background:linear-gradient(90deg,#059669,#0d9488);text-decoration:none">
            Cek Antrean QC ({{ $menungguQC }}) →
        </a>
        <a href="/gudang/opname" class="px-4 py-2.5 rounded-2xl text-xs font-bold bg-white border border-emerald-200 text-emerald-800 hover:bg-emerald-50" style="text-decoration:none">
            Stock Opname
        </a>
    </div>
</div>

@if($sesiOpnameAktif)
<a href="/gudang/opname/{{ $sesiOpnameAktif->id }}" class="block mb-5 rounded-3xl p-4 text-white shadow-card" style="background:linear-gradient(120deg,#065f46,#0d9488);text-decoration:none">
    <div class="flex items-center justify-between gap-3">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-200">Sesi Stock Opname Gudang Sedang Berjalan</div>
            <div class="font-extrabold text-base mt-0.5">Lanjutkan Sesi #{{ $sesiOpnameAktif->id }} (Cakupan: {{ $sesiOpnameAktif->cakupan }})</div>
            <div class="text-xs text-emerald-100 mt-0.5">Terisi {{ $sesiOpnameAktif->terisi() }} dari {{ $sesiOpnameAktif->total() }} varian</div>
        </div>
        <span class="bg-white/20 px-4 py-2 rounded-2xl text-xs font-extrabold">Lanjutkan →</span>
    </div>
</a>
@endif

{{-- 4 KPI OPERASIONAL GUDANG (TANPA OMZET / HARGA) --}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    <a href="/gudang/penerimaan?tab=menunggu" class="bg-white rounded-3xl shadow-card p-5 border border-slate-100 hover:border-emerald-300 transition block" style="text-decoration:none">
        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Perlu Cek QC / Hitung Ulang</div>
        <div class="text-3xl font-black mt-1 {{ $menungguQC > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $menungguQC }}</div>
        <div class="text-xs text-slate-500 mt-1">Surat jalan baru & hitung ulang</div>
    </a>
    <a href="/gudang/penerimaan?tab=menunggu_acc" class="bg-white rounded-3xl shadow-card p-5 border border-slate-100 hover:border-amber-300 transition block" style="text-decoration:none">
        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Menunggu ACC Admin</div>
        <div class="text-3xl font-black mt-1 {{ $menungguAcc > 0 ? 'text-amber-600' : 'text-slate-700' }}">{{ $menungguAcc }}</div>
        <div class="text-xs text-slate-500 mt-1">Laporan QC menunggu persetujuan Admin</div>
    </a>
    <a href="/gudang/stok?filter=ready_gudang" class="bg-white rounded-3xl shadow-card p-5 border border-emerald-200 bg-emerald-50/40 hover:border-emerald-400 transition block" style="text-decoration:none">
        <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Stok Gudang Ready</div>
        <div class="text-3xl font-black mt-1 text-emerald-800">{{ number_format($totalReadyGudang) }} <span class="text-sm font-bold">pcs</span></div>
        <div class="text-xs text-emerald-700/80 mt-1">{{ $skuSiapRilis }} produk siap dirilis Admin</div>
    </a>
    <a href="/gudang/stok?filter=kritis_katalog" class="bg-white rounded-3xl shadow-card p-5 border border-slate-100 hover:border-sky-300 transition block" style="text-decoration:none">
        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Katalog Pembeli Menipis</div>
        <div class="text-3xl font-black mt-1 {{ $katalogMenipis > 0 ? 'text-sky-700' : 'text-slate-700' }}">{{ $katalogMenipis }}</div>
        <div class="text-xs text-slate-500 mt-1">Produk aktif dengan stok katalog ≤ 10</div>
    </a>
</div>

<div class="grid gap-5 lg:grid-cols-2 lg:items-start">
    {{-- ANTREAN CEK KEDATANGAN --}}
    <div class="bg-white rounded-3xl shadow-card p-5 border border-slate-100">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="font-extrabold text-base text-slate-900">Antrean Cek Kedatangan (QC)</h2>
                <p class="text-[11px] text-slate-500">Surat jalan baru dari Admin & permintaan hitung ulang fisik</p>
            </div>
            <a href="/gudang/penerimaan" class="text-xs font-extrabold text-emerald-700 hover:underline" style="text-decoration:none">Lihat semua →</a>
        </div>

        @forelse($antrean as $p)
        @php $isRecount = $p->status === 'hitung_ulang'; @endphp
        <a href="/gudang/penerimaan/{{ $p->id }}" class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border {{ $isRecount ? 'border-rose-300 bg-rose-50/50 hover:bg-rose-50' : 'border-slate-100 hover:border-emerald-300 hover:bg-emerald-50/40' }} transition mb-2" style="text-decoration:none">
            <div class="min-w-0">
                <div class="font-extrabold text-sm text-slate-900 truncate flex items-center gap-1.5 flex-wrap">
                    <span>{{ $p->no_surat_jalan }}</span>
                    @if($isRecount)
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200"><svg class="w-2.5 h-2.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg><span>HITUNG ULANG</span></span>
                    @endif
                    @if($p->blind_count)<span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-emerald-100 text-emerald-800"><svg class="w-2.5 h-2.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND</span></span>@endif
                </div>
                <div class="text-xs text-slate-500 mt-0.5">
                    Supplier: <b>{{ $p->supplier ?: '-' }}</b> •
                    @if($p->blind_count)
                        {{ $p->items_count }} jenis barang (Hitung Fisik Wajib)
                    @else
                        {{ $p->items_count }} item ({{ $p->items->sum('qty_klaim') }} pcs)
                    @endif
                </div>
                @if($isRecount && $p->catatan_acc)
                    <div class="text-[11px] text-rose-700 font-semibold mt-0.5 truncate">Catatan Admin: {{ $p->catatan_acc }}</div>
                @endif
                <div class="text-[11px] text-slate-400 mt-0.5">Dicatat {{ $p->user->name ?? 'Admin' }} • {{ $p->created_at->format('d M Y, H:i') }} WIB</div>
            </div>
            <span class="shrink-0 px-3 py-1.5 rounded-xl {{ $isRecount ? 'bg-rose-600' : 'bg-emerald-600' }} text-white text-xs font-extrabold">{{ $isRecount ? 'Hitung Ulang →' : 'Periksa →' }}</span>
        </a>
        @empty
        <div class="text-center py-8 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
            <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto mb-2">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div class="font-bold text-sm text-slate-700">Semua kedatangan sudah selesai di-QC</div>
            <div class="text-xs text-slate-400 mt-0.5">Menunggu Admin mencatat surat jalan baru.</div>
        </div>
        @endforelse
    </div>

    {{-- MUTASI STOK GUDANG TERBARU --}}
    <div class="bg-white rounded-3xl shadow-card p-5 border border-slate-100">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="font-extrabold text-base text-slate-900">Aktivitas Stok Gudang Terbaru</h2>
                <p class="text-[11px] text-slate-500">Riwayat masuk QC, rilis Admin, opname & keluar manual</p>
            </div>
            <a href="/gudang/mutasi" class="text-xs font-extrabold text-emerald-700 hover:underline" style="text-decoration:none">Semua mutasi →</a>
        </div>

        @forelse($mutasiTerbaru as $m)
        <div class="flex items-center justify-between gap-3 py-2.5 border-b border-slate-100 last:border-b-0 text-xs">
            <div class="min-w-0">
                <div class="font-bold text-slate-800 truncate">
                    {{ $m->product->nama ?? 'Produk' }}
                    @if($m->variant)<span class="text-slate-400 font-normal">({{ $m->variant->label() }})</span>@endif
                </div>
                <div class="text-[11px] text-slate-500 truncate">{{ $m->keterangan }}</div>
                <div class="text-[10px] text-slate-400">{{ $m->created_at->format('d M, H:i') }} • {{ $m->stok_sebelum }} → {{ $m->stok_sesudah }}</div>
            </div>
            <span class="shrink-0 px-2.5 py-1 rounded-xl font-black {{ $m->tipe === 'masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                {{ $m->tipe === 'masuk' ? '+' : '−' }}{{ $m->qty }}
            </span>
        </div>
        @empty
        <div class="text-center py-8 bg-slate-50 rounded-2xl border border-dashed border-slate-200 text-xs text-slate-400">
            Belum ada mutasi pada kantong Stok Gudang Ready.
        </div>
        @endforelse
    </div>
</div>
@endsection

@extends('layouts.web-admin')
@section('title','Detail Penerimaan '.$penerimaan->no_surat_jalan)
@section('content')

@php $sm = $penerimaan->statusMeta(); $km = $penerimaan->klaimMeta(); @endphp

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <a href="/admin/penerimaan" class="text-xs font-bold text-purple-700 hover:underline" style="text-decoration:none">← Kembali ke Barang Masuk</a>
        <h1 class="font-extrabold text-2xl text-slate-900 mt-1 flex items-center gap-2.5 flex-wrap">
            <span>{{ $penerimaan->no_surat_jalan }}</span>
            <span class="px-3 py-1 rounded-full text-xs font-extrabold border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
            @if($penerimaan->blind_count)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND COUNT</span></span>
            @endif
        </h1>
        <div class="text-xs text-slate-500 mt-1 space-y-1">
            <div>
                Supplier: <b class="text-slate-800">{{ $penerimaan->supplier ?: '-' }}</b>
                • PIC Gudang: <b class="text-slate-800">{{ $penerimaan->assignee->name ?? 'Semua Staff Gudang' }}</b>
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
            @if($penerimaan->catatan_admin)
                <div class="text-purple-800 inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Instruksi Admin: <b>{{ $penerimaan->catatan_admin }}</b></span></div>
            @endif
            @if($penerimaan->foto_surat_jalan)
                <div><a href="/storage/{{ $penerimaan->foto_surat_jalan }}" target="_blank" class="inline-flex items-center gap-1 font-extrabold text-purple-700 underline"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg><span>Lihat Foto Surat Jalan Asli ↗</span></a></div>
            @endif
        </div>
    </div>
    @if($penerimaan->bisaDicekGudang())
    <div class="flex gap-2 flex-wrap">
        @if($penerimaan->status === 'dicatat')
        <a href="/admin/penerimaan/{{ $penerimaan->id }}/edit" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold bg-purple-100 border border-purple-300 text-purple-900 hover:bg-purple-200" style="text-decoration:none">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            <span>Edit Surat Jalan</span>
        </a>
        @endif
        <a href="https://wa.me/{{ \App\Services\WaNotifier::normalize($penerimaan->assignee->hp ?? '') }}?text={{ urlencode($penerimaan->teksTugasWa()) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-50" style="text-decoration:none">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <span>Kirim ke WA Petugas ↗</span>
        </a>
        <a href="/gudang/penerimaan/{{ $penerimaan->id }}" class="px-4 py-2.5 rounded-2xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm" style="text-decoration:none">
            Buka di Portal Gudang (QC) →
        </a>
    </div>
    @endif
</div>

@if($penerimaan->menungguAcc())
{{-- TAHAP 3 (SOLUSI B): LAPORAN QC DITERIMA -> ADMIN REVIEW & ACC / HITUNG ULANG --}}
<div class="rounded-3xl bg-amber-50 border-2 border-amber-300 p-5 mb-4 text-sm text-amber-950 flex items-start gap-3">
    <span class="w-10 h-10 rounded-2xl bg-amber-200 text-amber-900 flex items-center justify-center shrink-0">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
    </span>
    <div>
        <div class="font-extrabold text-base text-amber-900">Laporan QC Gudang Diterima — Menunggu ACC Admin</div>
        <p class="text-xs text-amber-800 mt-1 leading-relaxed">
            Petugas <b>{{ $penerimaan->verifier->name ?? 'Gudang' }}</b> sudah selesai menghitung fisik barang.
            <b>Stok Gudang Ready belum bertambah</b> sampai Anda menekan <b>ACC</b>. Periksa tabel rincian di bawah, lalu pilih <b>ACC &amp; Masukkan Stok</b> atau <b>Minta Hitung Ulang</b>.
        </p>
    </div>
</div>

<div class="bg-white rounded-3xl shadow-card overflow-x-auto border border-slate-100 mb-5">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
                <th class="px-4 py-3">Barang & Varian</th>
                <th class="px-3 py-3 text-center">Klaim</th>
                <th class="px-3 py-3 text-center text-emerald-700">Lolos (Usulan)</th>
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
                <td class="px-4 py-3 text-xs">
                    <div class="font-bold text-slate-900">{{ $it->product->nama ?? 'Produk' }}</div>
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
                        <a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-purple-700 font-bold underline"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Lihat Foto Bukti ↗</span></a>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@php $totalLolosUsulan = $penerimaan->items->sum('qty_lolos'); @endphp
<div class="grid gap-4 lg:grid-cols-2">
    {{-- OPSI 1: ACC ADMIN --}}
    <form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/acc" class="bg-white rounded-3xl shadow-card p-6 border-2 border-emerald-300 flex flex-col justify-between gap-4" onsubmit="return confirm('ACC laporan QC ini? Sebanyak {{ $totalLolosUsulan }} pcs akan resmi masuk ke Stok Gudang Ready.')">
        @csrf
        <div>
            <div class="flex items-center gap-2 text-emerald-800 font-extrabold text-base">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Setujui (ACC) &amp; Masukkan ke Stok Gudang</span>
            </div>
            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                Sebanyak <b>{{ $totalLolosUsulan }} pcs</b> barang bagus akan resmi ditambahkan ke <b>Stok Gudang Ready</b> dan Anda bisa langsung merilisnya ke katalog pembeli.
            </p>
            <div class="mt-3">
                <label class="block text-[11px] font-extrabold text-slate-600 mb-1">Catatan ACC Admin (opsional)</label>
                <input type="text" name="catatan_acc" value="{{ old('catatan_acc') }}" maxlength="500" placeholder="Misal: Laporan sudah dicek dan disetujui..." class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs">
            </div>
        </div>
        <button type="submit" class="w-full py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm cursor-pointer">
            ACC &amp; Masukkan {{ $totalLolosUsulan }} pcs ke Stok Gudang Ready →
        </button>
    </form>

    {{-- OPSI 2: MINTA HITUNG ULANG --}}
    <form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/hitung-ulang" class="bg-white rounded-3xl shadow-card p-6 border-2 border-rose-200 flex flex-col justify-between gap-4" onsubmit="return confirm('Kirim permintaan hitung ulang ke Staff Gudang? Stok tidak berubah.')">
        @csrf
        <div>
            <div class="flex items-center gap-2 text-rose-700 font-extrabold text-base">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                <span>Minta Staff Gudang Hitung Ulang</span>
            </div>
            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                Gunakan jika angka hitungan diragukan atau butuh pengecekan fisik ulang. Stok tidak berubah dan surat jalan langsung kembali ke antrean gudang dengan catatan Anda.
            </p>
            <div class="mt-3">
                <label class="block text-[11px] font-extrabold text-rose-700 mb-1">Alasan / Instruksi Hitung Ulang (wajib min. 5 huruf) *</label>
                <input type="text" name="catatan_acc" value="{{ old('catatan_acc') }}" required minlength="5" maxlength="500" placeholder="Misal: Selisih kurang 5 pcs terlalu besar, tolong cek ulang dus belakang..." class="w-full border border-rose-200 rounded-2xl px-3.5 py-2.5 text-xs">
            </div>
        </div>
        <button type="submit" class="w-full py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs shadow-sm cursor-pointer">
            Kirim Permintaan Hitung Ulang ke Gudang
        </button>
    </form>
</div>

@elseif(!$penerimaan->bisaDicekGudang())
{{-- SUDAH DI-ACC ADMIN (diverifikasi / bermasalah / ditolak) --}}
@if($penerimaan->approver)
<div class="rounded-2xl bg-purple-50 border border-purple-200 p-4 mb-4 text-xs text-purple-950 flex items-center justify-between flex-wrap gap-2">
    <div>
        <span class="font-extrabold text-purple-900">Disetujui (ACC) oleh {{ $penerimaan->approver->name }}</span>
        @if($penerimaan->approved_at) • {{ $penerimaan->approved_at->format('d M Y, H:i') }} WIB @endif
        @if($penerimaan->catatan_acc)
            <div class="mt-0.5 text-purple-800">Catatan ACC: <b>{{ $penerimaan->catatan_acc }}</b></div>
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
                <td class="px-4 py-3 text-xs">
                    <div class="font-bold text-slate-900">{{ $it->product->nama ?? 'Produk' }}</div>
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
                        <a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-purple-700 font-bold underline"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg><span>Lihat Foto Bukti ↗</span></a>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if($penerimaan->items->sum('qty_lolos') > 0)
<div class="mt-4 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 flex items-center justify-between flex-wrap gap-3 text-xs">
    <div class="text-emerald-900">
        <b>{{ $penerimaan->items->sum('qty_lolos') }} pcs</b> barang lolos sudah di-ACC &amp; masuk ke <b>Stok Gudang Ready</b>. Belum tayang ke pembeli sebelum Admin merilis ke katalog.
    </div>
    <a href="/admin/produk?filter=siap_rilis" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold" style="text-decoration:none">
        Rilis ke Katalog Pembeli →
    </a>
</div>
@endif

@if($penerimaan->adaMasalah() || $penerimaan->items->sum('qty_lebih') > 0)
<div class="mt-5 bg-white rounded-3xl shadow-card p-6 border border-amber-200">
    <div class="flex items-center justify-between flex-wrap gap-3 pb-3 mb-4 border-b border-amber-100">
        <div>
            <h2 class="font-extrabold text-base text-slate-900">Catatan Tindak Lanjut Selisih (Opsional — Khusus Admin)</h2>
            <div class="text-xs text-slate-500 mt-0.5">
                Status tindak lanjut: <span class="px-2.5 py-0.5 rounded-full font-extrabold {{ $km['bg'] }}">{{ $km['label'] }}</span>
                @if($penerimaan->tindak_lanjut_at) • Diperbarui {{ $penerimaan->tindak_lanjut_at->format('d M Y, H:i') }} WIB @endif
            </div>
        </div>
        <a href="https://wa.me/?text={{ urlencode($penerimaan->teksBeritaAcaraWa()) }}" target="_blank"
           class="px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm inline-flex items-center gap-1.5" style="text-decoration:none">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <span>Kirim Berita Acara Selisih via WA ↗</span>
        </a>
    </div>

    <form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/klaim" class="grid gap-4 md:grid-cols-3 items-end">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-extrabold text-slate-700 mb-1">Status Tindak Lanjut</label>
            <select name="status_klaim" required class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs font-bold">
                @foreach([
                    'menunggu_supplier' => 'Belum Ditindaklanjuti',
                    'diklaim' => 'Sudah Dikomplain / Diproses',
                    'diganti_barang' => 'Selesai — Diganti Barang Susulan',
                    'refund_potong_tagihan' => 'Selesai — Refund / Potong Tagihan',
                    'selesai' => 'Tindak Lanjut Selesai / Ditutup',
                ] as $sk => $sl)
                    <option value="{{ $sk }}" {{ $penerimaan->status_klaim === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-extrabold text-slate-700 mb-1">Catatan Resolusi Admin</label>
            <input type="text" name="catatan_klaim" value="{{ old('catatan_klaim', $penerimaan->catatan_klaim) }}" maxlength="500" placeholder="Contoh: Sudah diganti barang baru / potong tagihan..." class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs">
        </div>
        <div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-2xl bg-purple-900 hover:bg-purple-800 text-white font-extrabold text-xs cursor-pointer">
                Simpan Catatan
            </button>
        </div>
    </form>
</div>
@endif

@else
{{-- MENUNGGU CEK GUDANG / SEDANG DIMINTA HITUNG ULANG --}}
@if($penerimaan->status === 'hitung_ulang')
<div class="rounded-3xl bg-rose-50 border-2 border-rose-300 p-5 mb-4 text-sm text-rose-950">
    <div class="font-extrabold text-base text-rose-800 inline-flex items-center gap-2">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
        <span>Menunggu Hitung Ulang oleh Staff Gudang</span>
    </div>
    @if($penerimaan->catatan_acc)
        <p class="text-xs text-rose-900 font-semibold mt-1">Alasan yang dikirim Admin: {{ $penerimaan->catatan_acc }}</p>
    @endif
    <p class="text-xs text-rose-700 mt-1">Stok belum bertambah. Surat jalan sudah dikembalikan ke antrean Portal Gudang untuk dicek ulang.</p>
</div>
@else
<div class="rounded-3xl bg-sky-50 border border-sky-200 p-5 mb-4 text-sm text-sky-900">
    <div class="font-extrabold text-base inline-flex items-center gap-2"><svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Menunggu Pengecekan Fisik (QC) oleh Tim Gudang</span></div>
    <p class="text-xs text-sky-800 mt-1">
        Surat jalan ini sudah tampil otomatis di <b>Portal Gudang → Cek Kedatangan</b>. Setelah Staff Gudang selesai hitung fisik, laporan akan masuk ke Anda untuk di-ACC.
    </p>
</div>
@endif

<div class="bg-white rounded-3xl shadow-card overflow-x-auto border border-slate-100 mb-4">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-[11px] uppercase text-slate-500">
                <th class="px-4 py-3">Barang & Varian</th>
                <th class="px-4 py-3 text-center">Jumlah Klaim Surat Jalan</th>
                <th class="px-4 py-3">Status Katalog</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($penerimaan->items as $it)
            <tr>
                <td class="px-4 py-3 text-xs">
                    <div class="font-bold text-slate-900">{{ $it->product->nama ?? 'Produk' }}</div>
                    @if($it->variant)<div class="text-[11px] text-slate-500">{{ $it->variant->label() }} ({{ $it->variant->sku }})</div>@endif
                </td>
                <td class="px-4 py-3 text-center font-black">{{ $it->qty_klaim }} pcs</td>
                <td class="px-4 py-3 text-xs">
                    <span class="px-2 py-0.5 rounded-lg font-bold {{ optional($it->product)->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                        {{ optional($it->product)->is_active ? 'Tayang (ON)' : 'Draft (OFF)' }}
                    </span>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<details class="bg-white rounded-3xl shadow-card p-5 border border-slate-100 mb-3">
    <summary class="font-extrabold text-xs text-slate-700 cursor-pointer inline-flex items-center gap-1.5"><svg class="w-3.5 h-3.5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg><span>Form QC Darurat oleh Admin (jika ingin verifikasi langsung tanpa akun gudang)</span></summary>
    <form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/verifikasi" enctype="multipart/form-data" class="mt-4 space-y-3" onsubmit="return confirm('Sahkan hasil QC? Barang lolos masuk ke Stok Gudang Ready.')">
        @csrf
        @foreach($penerimaan->items as $it)
        <div class="border border-slate-200 rounded-2xl p-3 text-xs">
            <div class="font-bold text-slate-900 mb-2">{{ $it->product->nama ?? '' }} ({{ $it->variant->label() ?? '-' }}) — Klaim: <b>{{ $it->qty_klaim }}</b></div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                <label>Lolos<input name="hasil[{{ $it->id }}][lolos]" type="number" min="0" value="{{ $it->qty_klaim }}" class="w-full border rounded-xl px-2 py-1.5 text-center font-bold" required></label>
                <label>Rusak<input name="hasil[{{ $it->id }}][rusak]" type="number" min="0" value="0" class="w-full border rounded-xl px-2 py-1.5 text-center font-bold"></label>
                <label>Kurang<input name="hasil[{{ $it->id }}][kurang]" type="number" min="0" value="0" class="w-full border rounded-xl px-2 py-1.5 text-center font-bold"></label>
                <label>Salah<input name="hasil[{{ $it->id }}][salah]" type="number" min="0" value="0" class="w-full border rounded-xl px-2 py-1.5 text-center font-bold"></label>
                <label>+Lebih<input name="hasil[{{ $it->id }}][lebih]" type="number" min="0" value="0" class="w-full border rounded-xl px-2 py-1.5 text-center font-bold"></label>
            </div>
            <div class="grid sm:grid-cols-2 gap-2 mt-2">
                <input name="hasil[{{ $it->id }}][catatan]" placeholder="Catatan QC (opsional)" maxlength="200" class="w-full border rounded-xl px-2.5 py-1.5 text-xs">
                <input type="file" name="foto_bukti[{{ $it->id }}]" accept="image/*" class="w-full text-xs">
            </div>
        </div>
        @endforeach
        <button type="submit" class="w-full py-3 rounded-2xl text-white font-extrabold text-xs cursor-pointer" style="background:linear-gradient(90deg,#059669,#0d9488)">Sahkan Hasil QC → Stok Gudang Ready</button>
    </form>
</details>

<form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}" onsubmit="return confirm('Batalkan catatan kedatangan ini? Stok tidak berubah.')">
    @csrf
    @method('DELETE')
    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-xs cursor-pointer">Batalkan Catatan Kedatangan</button>
</form>
@endif
@endsection

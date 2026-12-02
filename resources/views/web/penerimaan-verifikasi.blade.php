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
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>Dicatat Admin: <b class="text-slate-800">{{ $penerimaan->created_at->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->user->name ?? '-' }})</span>
                @if($penerimaan->verifier)
                    <span class="inline-flex items-center gap-1 text-emerald-700"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>Selesai QC: <b>{{ optional($penerimaan->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->verifier->name }})</span>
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
    @if($penerimaan->status === 'dicatat')
    <div class="flex gap-2 flex-wrap">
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

@if($penerimaan->status !== 'dicatat')
{{-- HASIL QC GUDANG + PANEL KLAIM SUPPLIER --}}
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
                        <a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="inline-block mt-1 text-purple-700 font-bold underline">Lihat Foto Bukti ↗</a>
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
        <b>{{ $penerimaan->items->sum('qty_lolos') }} pcs</b> barang lolos QC sudah masuk ke <b>Stok Gudang Ready</b>. Belum tayang ke pembeli sebelum Admin merilis ke katalog.
    </div>
    <a href="/admin/produk?filter=siap_rilis" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold" style="text-decoration:none">
        Rilis ke Katalog Pembeli →
    </a>
</div>
@endif

@if($penerimaan->adaMasalah() || $penerimaan->items->sum('qty_lebih') > 0)
<div class="mt-5 bg-white rounded-3xl shadow-card p-6 border-2 border-amber-300">
    <div class="flex items-center justify-between flex-wrap gap-3 pb-3 mb-4 border-b border-amber-100">
        <div>
            <h2 class="font-extrabold text-lg text-slate-900">Tindak Lanjut Klaim Supplier (Khusus Admin)</h2>
            <div class="text-xs text-slate-500 mt-0.5">
                Status saat ini: <span class="px-2.5 py-0.5 rounded-full font-extrabold {{ $km['bg'] }}">{{ $km['label'] }}</span>
                @if($penerimaan->tindak_lanjut_at) • Terakhir diperbarui {{ $penerimaan->tindak_lanjut_at->format('d M Y, H:i') }} @endif
            </div>
        </div>
        <a href="https://wa.me/?text={{ urlencode($penerimaan->teksBeritaAcaraWa()) }}" target="_blank"
           class="px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm inline-flex items-center gap-1.5" style="text-decoration:none">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <span>Kirim Berita Acara ke WA Supplier ↗</span>
        </a>
    </div>

    <form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/klaim" class="grid gap-4 md:grid-cols-3 items-end">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-extrabold text-slate-700 mb-1">Update Status Klaim</label>
            <select name="status_klaim" required class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs font-bold">
                @foreach([
                    'menunggu_supplier' => 'Menunggu Respon Supplier',
                    'diklaim' => 'Sudah Diklaim ke Supplier',
                    'diganti_barang' => 'Selesai — Diganti Barang Susulan',
                    'refund_potong_tagihan' => 'Selesai — Refund / Potong Tagihan',
                    'selesai' => 'Klaim Ditutup / Selesai',
                ] as $sk => $sl)
                    <option value="{{ $sk }}" {{ $penerimaan->status_klaim === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-extrabold text-slate-700 mb-1">Catatan Kesepakatan / Resolusi</label>
            <input type="text" name="catatan_klaim" value="{{ old('catatan_klaim', $penerimaan->catatan_klaim) }}" maxlength="500" placeholder="Contoh: Supplier setuju potong invoice Rp 250.000..." class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs">
        </div>
        <div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-2xl bg-purple-900 hover:bg-purple-800 text-white font-extrabold text-xs cursor-pointer">
                Simpan Status Klaim
            </button>
        </div>
    </form>
</div>
@endif

@else
{{-- MENUNGGU CEK GUDANG --}}
<div class="rounded-3xl bg-sky-50 border border-sky-200 p-5 mb-4 text-sm text-sky-900">
    <div class="font-extrabold text-base inline-flex items-center gap-2"><svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Menunggu Pengecekan Fisik (QC) oleh Tim Gudang</span></div>
    <p class="text-xs text-sky-800 mt-1">
        Surat jalan ini sudah tampil otomatis di <b>Portal Gudang → Cek Kedatangan</b>. Stok gudang maupun stok katalog belum bertambah sampai QC disahkan.
    </p>
</div>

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

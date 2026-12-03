@extends('layouts.admin')
@section('title','Detail '.$penerimaan->no_surat_jalan)
@section('back', '/admin/penerimaan')
@section('content')

@php $sm = $penerimaan->statusMeta(); $km = $penerimaan->klaimMeta(); @endphp

<div class="glass rounded-2xl shadow-card p-3.5 mb-3">
    <div class="flex items-start justify-between gap-2">
        <div>
            <div class="font-extrabold text-base text-slate-900">{{ $penerimaan->no_surat_jalan }}</div>
            <div class="text-xs text-slate-500">Supplier: <b>{{ $penerimaan->supplier ?: '-' }}</b> • PIC: <b>{{ $penerimaan->assignee->name ?? 'Semua' }}</b></div>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
    </div>
    @if($penerimaan->blind_count)<div class="mt-1"><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>BLIND COUNT</span></span></div>@endif
    <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Dicatat: <b>{{ $penerimaan->created_at->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->user->name ?? '-' }})</span></div>
    @if($penerimaan->verifier)
    <div class="text-[11px] text-emerald-700 mt-0.5 flex items-center gap-1"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span>Dicek Gudang: <b>{{ optional($penerimaan->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->verifier->name }})</span></div>
    @endif
    @if($penerimaan->approver && !$penerimaan->bisaDicekGudang())
    <div class="text-[11px] text-purple-700 mt-0.5 flex items-center gap-1"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg><span>ACC Admin: <b>{{ optional($penerimaan->approved_at)->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->approver->name }})</span></div>
    @endif
    @if($penerimaan->catatan_admin)
    <div class="text-[11px] text-purple-800 mt-1 flex items-center gap-1"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg><span>Instruksi: <b>{{ $penerimaan->catatan_admin }}</b></span></div>
    @endif
    @if($penerimaan->foto_surat_jalan)
    <a href="/storage/{{ $penerimaan->foto_surat_jalan }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-purple-700 underline mt-1"><svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg><span>Lihat Foto Surat Jalan ↗</span></a>
    @endif
</div>

@if($penerimaan->menungguAcc())
<div class="rounded-2xl bg-amber-50 border-2 border-amber-300 p-3.5 mb-3 text-xs text-amber-950">
    <div class="font-extrabold text-amber-900 inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
        <span>Menunggu ACC Admin</span>
    </div>
    <div class="text-[11px] text-amber-800 mt-1">Staff Gudang selesai cek fisik. Stok belum masuk gudang sampai Anda klik ACC.</div>
</div>

<div class="space-y-2 mb-3">
    @foreach($penerimaan->items as $it)
    <div class="glass rounded-2xl p-3 text-xs">
        <div class="font-extrabold text-slate-900">{{ $it->product->nama ?? 'Produk' }}</div>
        @if($it->variant)<div class="text-[11px] text-slate-500">{{ $it->variant->label() }}</div>@endif
        <div class="grid grid-cols-3 gap-1.5 mt-2 text-center text-[11px]">
            <div class="bg-slate-50 rounded-xl p-1.5"><span class="block text-slate-400">Klaim</span><b>{{ $it->qty_klaim }}</b></div>
            <div class="bg-emerald-50 rounded-xl p-1.5"><span class="block text-emerald-700">Lolos</span><b class="text-emerald-800">{{ $it->qty_lolos }}</b></div>
            <div class="bg-rose-50 rounded-xl p-1.5"><span class="block text-rose-700">Masalah</span><b class="text-rose-800">{{ $it->totalBermasalah() }}</b></div>
        </div>
        @if($it->totalBermasalah() > 0 || $it->qty_lebih > 0)
        <div class="text-[11px] text-slate-600 mt-1">Rusak {{ $it->qty_rusak }} • Kurang {{ $it->qty_kurang }} • Salah {{ $it->qty_salah }} • Lebih +{{ $it->qty_lebih }}</div>
        @endif
        @if($it->catatan)<div class="text-[11px] text-slate-500 mt-1">Catatan: {{ $it->catatan }}</div>@endif
        @if($it->foto_bukti)<a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="text-purple-700 font-bold underline mt-1 inline-block">Lihat Foto Bukti ↗</a>@endif
    </div>
    @endforeach
</div>

@php $totalLolosM = $penerimaan->items->sum('qty_lolos'); @endphp
<form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/acc" class="bg-white rounded-3xl shadow-card p-4 border-2 border-emerald-300 text-xs space-y-2.5 mb-3" onsubmit="return confirm('ACC laporan QC ini? {{ $totalLolosM }} pcs akan masuk ke Stok Gudang Ready.')">
    @csrf
    <div class="font-extrabold text-sm text-emerald-800">Setujui (ACC) &amp; Masukkan ke Stok Gudang</div>
    <input type="text" name="catatan_acc" value="{{ old('catatan_acc') }}" maxlength="500" placeholder="Catatan ACC (opsional)..." class="w-full border border-slate-200 rounded-xl px-3 py-2">
    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white font-extrabold">ACC &amp; Masukkan {{ $totalLolosM }} pcs ke Gudang →</button>
</form>

<form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/hitung-ulang" class="bg-white rounded-3xl shadow-card p-4 border-2 border-rose-200 text-xs space-y-2.5" onsubmit="return confirm('Minta Staff Gudang hitung ulang fisik barang ini?')">
    @csrf
    <div class="font-extrabold text-sm text-rose-700">Minta Staff Gudang Hitung Ulang</div>
    <input type="text" name="catatan_acc" value="{{ old('catatan_acc') }}" required minlength="5" maxlength="500" placeholder="Alasan hitung ulang (wajib min 5 huruf)..." class="w-full border border-rose-200 rounded-xl px-3 py-2">
    <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-600 text-white font-extrabold">Kirim Permintaan Hitung Ulang</button>
</form>

@elseif(!$penerimaan->bisaDicekGudang())
@if($penerimaan->catatan_acc)
<div class="rounded-2xl bg-purple-50 border border-purple-200 p-3 mb-3 text-xs text-purple-900">
    <b>Catatan ACC Admin:</b> {{ $penerimaan->catatan_acc }}
</div>
@endif

<div class="space-y-2 mb-3">
    @foreach($penerimaan->items as $it)
    <div class="glass rounded-2xl p-3 text-xs">
        <div class="font-extrabold text-slate-900">{{ $it->product->nama ?? 'Produk' }}</div>
        @if($it->variant)<div class="text-[11px] text-slate-500">{{ $it->variant->label() }}</div>@endif
        <div class="grid grid-cols-3 gap-1.5 mt-2 text-center text-[11px]">
            <div class="bg-slate-50 rounded-xl p-1.5"><span class="block text-slate-400">Klaim</span><b>{{ $it->qty_klaim }}</b></div>
            <div class="bg-emerald-50 rounded-xl p-1.5"><span class="block text-emerald-700">Lolos</span><b class="text-emerald-800">{{ $it->qty_lolos }}</b></div>
            <div class="bg-rose-50 rounded-xl p-1.5"><span class="block text-rose-700">Masalah</span><b class="text-rose-800">{{ $it->totalBermasalah() }}</b></div>
        </div>
        @if($it->totalBermasalah() > 0 || $it->qty_lebih > 0)
        <div class="text-[11px] text-slate-600 mt-1">Rusak {{ $it->qty_rusak }} • Kurang {{ $it->qty_kurang }} • Salah {{ $it->qty_salah }} • Lebih +{{ $it->qty_lebih }}</div>
        @endif
        @if($it->catatan)<div class="text-[11px] text-slate-500 mt-1">Catatan: {{ $it->catatan }}</div>@endif
        @if($it->foto_bukti)<a href="/storage/{{ $it->foto_bukti }}" target="_blank" class="text-purple-700 font-bold underline mt-1 inline-block">Lihat Foto Bukti ↗</a>@endif
    </div>
    @endforeach
</div>

@if($penerimaan->items->sum('qty_lolos') > 0)
<a href="/admin/produk?filter=siap_rilis" class="block text-center py-2.5 rounded-2xl bg-emerald-700 text-white font-extrabold text-xs mb-3" style="text-decoration:none">
    Rilis {{ $penerimaan->items->sum('qty_lolos') }} pcs Ready Gudang ke Katalog →
</a>
@endif

@if($penerimaan->adaMasalah() || $penerimaan->items->sum('qty_lebih') > 0)
<div class="bg-white rounded-3xl shadow-card p-4 border border-amber-200 text-xs space-y-3">
    <div>
        <div class="font-extrabold text-sm text-slate-900">Catatan Tindak Lanjut Selisih (Opsional)</div>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full font-extrabold {{ $km['bg'] }}">{{ $km['label'] }}</span>
    </div>
    <a href="https://wa.me/?text={{ urlencode($penerimaan->teksBeritaAcaraWa()) }}" target="_blank" class="flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-emerald-600 text-white font-extrabold" style="text-decoration:none">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
        <span>Kirim Berita Acara via WA ↗</span>
    </a>
    <form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/klaim" class="space-y-2">
        @csrf @method('PUT')
        <select name="status_klaim" required class="w-full border border-slate-200 rounded-xl px-3 py-2 font-bold">
            @foreach(['menunggu_supplier'=>'Belum Ditindaklanjuti','diklaim'=>'Sudah Dikomplain / Diproses','diganti_barang'=>'Selesai — Diganti Barang','refund_potong_tagihan'=>'Selesai — Refund/Potong Tagihan','selesai'=>'Tindak Lanjut Selesai'] as $sk => $sl)
                <option value="{{ $sk }}" {{ $penerimaan->status_klaim === $sk ? 'selected' : '' }}>{{ $sl }}</option>
            @endforeach
        </select>
        <input type="text" name="catatan_klaim" value="{{ old('catatan_klaim', $penerimaan->catatan_klaim) }}" placeholder="Catatan resolusi..." class="w-full border border-slate-200 rounded-xl px-3 py-2">
        <button type="submit" class="w-full py-2.5 rounded-xl bg-purple-900 text-white font-extrabold">Simpan Catatan</button>
    </form>
</div>
@endif

@else
@if($penerimaan->status === 'hitung_ulang')
<div class="rounded-2xl bg-rose-50 border-2 border-rose-300 p-3 text-xs text-rose-950 mb-3">
    <b class="inline-flex items-center gap-1 text-rose-800"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg><span>Diminta Hitung Ulang oleh Admin</span></b>
    @if($penerimaan->catatan_acc)<div class="mt-1 font-semibold text-rose-900">{{ $penerimaan->catatan_acc }}</div>@endif
    <a href="/gudang/penerimaan/{{ $penerimaan->id }}" class="block mt-2 text-center py-2 rounded-xl bg-rose-600 text-white font-extrabold" style="text-decoration:none">Buka di Portal Gudang →</a>
</div>
@else
<div class="rounded-2xl bg-sky-50 border border-sky-200 p-3 text-xs text-sky-900 mb-3">
    <b class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Menunggu Cek QC Gudang.</span></b> Surat jalan sudah tampil di Portal Gudang.
    <div class="grid grid-cols-2 gap-2 mt-2">
        <a href="/admin/penerimaan/{{ $penerimaan->id }}/edit" class="inline-flex items-center justify-center gap-1 py-2 rounded-xl bg-purple-100 border border-purple-300 text-purple-900 font-extrabold" style="text-decoration:none">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            <span>Edit Surat Jalan</span>
        </a>
        <a href="/gudang/penerimaan/{{ $penerimaan->id }}" class="text-center py-2 rounded-xl bg-emerald-600 text-white font-extrabold" style="text-decoration:none">Portal Gudang →</a>
    </div>
</div>
@endif
<form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}" onsubmit="return confirm('Batalkan catatan kedatangan ini?')">@csrf @method('DELETE')
    <button class="w-full bg-rose-50 text-rose-600 font-bold py-2.5 rounded-2xl text-xs">Batalkan Catatan</button>
</form>
@endif
@endsection

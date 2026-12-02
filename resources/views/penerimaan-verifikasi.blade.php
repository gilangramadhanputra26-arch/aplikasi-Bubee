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
    @if($penerimaan->blind_count)<div class="mt-1"><span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">🔒 BLIND COUNT</span></div>@endif
    <div class="text-[11px] text-slate-500 mt-1">🕒 Dicatat: <b>{{ $penerimaan->created_at->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->user->name ?? '-' }})</div>
    @if($penerimaan->verifier)
    <div class="text-[11px] text-emerald-700 mt-0.5">✅ Selesai QC: <b>{{ optional($penerimaan->verified_at)->format('d M Y, H:i') }} WIB</b> ({{ $penerimaan->verifier->name }})</div>
    @endif
    @if($penerimaan->catatan_admin)
    <div class="text-[11px] text-purple-800 mt-1">📝 Instruksi: <b>{{ $penerimaan->catatan_admin }}</b></div>
    @endif
    @if($penerimaan->foto_surat_jalan)
    <a href="/storage/{{ $penerimaan->foto_surat_jalan }}" target="_blank" class="inline-block text-[11px] font-extrabold text-purple-700 underline mt-1">📄 Lihat Foto Surat Jalan ↗</a>
    @endif
</div>

@if($penerimaan->status !== 'dicatat')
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
<div class="bg-white rounded-3xl shadow-card p-4 border-2 border-amber-300 text-xs space-y-3">
    <div>
        <div class="font-extrabold text-sm text-slate-900">Tindak Lanjut Klaim Supplier</div>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full font-extrabold {{ $km['bg'] }}">{{ $km['label'] }}</span>
    </div>
    <a href="https://wa.me/?text={{ urlencode($penerimaan->teksBeritaAcaraWa()) }}" target="_blank" class="block text-center py-2.5 rounded-xl bg-emerald-600 text-white font-extrabold" style="text-decoration:none">
        💬 Kirim Berita Acara ke WA Supplier ↗
    </a>
    <form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}/klaim" class="space-y-2">
        @csrf @method('PUT')
        <select name="status_klaim" required class="w-full border border-slate-200 rounded-xl px-3 py-2 font-bold">
            @foreach(['menunggu_supplier'=>'Menunggu Respon Supplier','diklaim'=>'Sudah Diklaim','diganti_barang'=>'Selesai — Diganti Barang','refund_potong_tagihan'=>'Selesai — Refund/Potong Tagihan','selesai'=>'Klaim Ditutup'] as $sk => $sl)
                <option value="{{ $sk }}" {{ $penerimaan->status_klaim === $sk ? 'selected' : '' }}>{{ $sl }}</option>
            @endforeach
        </select>
        <input type="text" name="catatan_klaim" value="{{ old('catatan_klaim', $penerimaan->catatan_klaim) }}" placeholder="Catatan kesepakatan supplier..." class="w-full border border-slate-200 rounded-xl px-3 py-2">
        <button type="submit" class="w-full py-2.5 rounded-xl bg-purple-900 text-white font-extrabold">Simpan Status Klaim</button>
    </form>
</div>
@endif

@else
<div class="rounded-2xl bg-sky-50 border border-sky-200 p-3 text-xs text-sky-900 mb-3">
    <b>🕒 Menunggu Cek QC Gudang.</b> Surat jalan sudah tampil di Portal Gudang.
    <a href="/gudang/penerimaan/{{ $penerimaan->id }}" class="block mt-2 text-center py-2 rounded-xl bg-emerald-600 text-white font-extrabold" style="text-decoration:none">Buka di Portal Gudang →</a>
</div>
<form method="POST" action="/admin/penerimaan/{{ $penerimaan->id }}" onsubmit="return confirm('Batalkan catatan kedatangan ini?')">@csrf @method('DELETE')
    <button class="w-full bg-rose-50 text-rose-600 font-bold py-2.5 rounded-2xl text-xs">Batalkan Catatan</button>
</form>
@endif
@endsection

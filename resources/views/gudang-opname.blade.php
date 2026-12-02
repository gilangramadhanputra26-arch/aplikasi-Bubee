@extends('layouts.gudang')
@section('title','Stock Opname Gudang')
@section('content')

<h1 class="font-extrabold text-lg text-slate-900 mb-1">Stock Opname Gudang</h1>
<p class="text-[11px] text-slate-500 mb-3">Audit fisik rak khusus kantong <b>Stok Gudang Ready</b> (stok katalog tidak berubah).</p>

@if($sesiJalan)
<a href="/gudang/opname/{{ $sesiJalan->id }}" class="block rounded-2xl p-4 text-white shadow-card mb-4" style="background:linear-gradient(135deg,#065f46,#0d9488);text-decoration:none">
    <div class="font-extrabold text-sm inline-flex items-center gap-1.5"><svg class="w-3.5 h-3.5 fill-current shrink-0" viewBox="0 0 24 24"><polygon points="6 3 20 12 6 21 6 3"/></svg><span>Lanjutkan Sesi #{{ $sesiJalan->id }} ({{ $sesiJalan->cakupan }})</span></div>
    <div class="text-xs text-emerald-100 mt-1">Terisi {{ $sesiJalan->terisi() }}/{{ $sesiJalan->total() }} varian • Tap untuk lanjut →</div>
</a>
@else
<form method="POST" action="/gudang/opname/mulai" class="bg-white rounded-2xl shadow-card p-4 border border-slate-100 space-y-3 mb-4">
    @csrf
    <div class="font-extrabold text-sm text-slate-900">Mulai Sesi Baru</div>
    <select name="cakupan" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold bg-slate-50">
        <option value="ready_gudang">Hanya Produk Ready Gudang (&gt; 0)</option>
        <option value="semua">Semua Produk</option>
        @foreach($kategoris as $kt)
            <option value="{{ $kt }}">Kategori: {{ $kt }}</option>
        @endforeach
    </select>
    <button type="submit" class="w-full py-3 rounded-xl text-white font-extrabold text-xs" style="background:linear-gradient(90deg,#059669,#0d9488)">MULAI HITUNG OPNAME →</button>
</form>
@endif

<div class="bg-white rounded-2xl shadow-card p-4 border border-slate-100">
    <div class="font-extrabold text-sm text-slate-900 mb-2">Riwayat Opname Gudang</div>
    @forelse($riwayat as $s)
    <div class="flex items-center justify-between py-2 border-b border-slate-100 last:border-b-0 text-xs">
        <div>
            <b class="text-emerald-800">Sesi #{{ $s->id }}</b> • {{ $s->cakupan }}
            <div class="text-[10px] text-slate-400">{{ $s->user->name ?? '-' }} • {{ $s->updated_at->format('d M H:i') }}</div>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">{{ ucfirst($s->status) }}</span>
    </div>
    @empty
    <div class="text-xs text-slate-400 text-center py-4">Belum ada riwayat opname gudang.</div>
    @endforelse
</div>
@endsection

@extends('layouts.web-gudang')
@section('title','Stock Opname Gudang')
@section('content')

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect width="8" height="4" x="8" y="3" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
            </span>
            <span>Stock Opname (Khusus Stok Gudang Ready)</span>
        </h1>
        <p class="text-xs text-slate-500 mt-1">Hitung fisik barang di rak gudang. Pengesahan opname hanya menyesuaikan <b>Stok Gudang Ready</b> dan tidak mengubah stok katalog pembeli.</p>
    </div>
    <a href="/gudang/mutasi?sumber=gudang" class="px-4 py-2 rounded-2xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100" style="text-decoration:none">Lihat Log Mutasi Gudang →</a>
</div>

<div class="grid gap-5 lg:grid-cols-2 lg:items-start">
    <div>
        @if($sesiJalan)
        <a href="/gudang/opname/{{ $sesiJalan->id }}" class="block rounded-3xl p-5 text-white shadow-card hover:opacity-95 transition" style="background:linear-gradient(135deg,#065f46,#0d9488);text-decoration:none">
            <div class="flex items-center justify-between gap-2">
                <span class="font-black text-lg inline-flex items-center gap-2"><svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24"><polygon points="6 3 20 12 6 21 6 3"/></svg><span>Lanjutkan Sesi Gudang #{{ $sesiJalan->id }}</span></span>
                <span class="bg-white/20 px-3 py-1 rounded-full text-xs font-extrabold uppercase">{{ $sesiJalan->cakupan }}</span>
            </div>
            <div class="text-xs text-emerald-100 mt-2">
                Progres: <b>{{ $sesiJalan->terisi() }}</b> dari <b>{{ $sesiJalan->total() }}</b> varian telah dihitung
            </div>
            <div class="mt-3 w-full bg-black/20 rounded-full h-2 overflow-hidden">
                <div class="bg-white h-full rounded-full" style="width:{{ $sesiJalan->total() > 0 ? round($sesiJalan->terisi() / $sesiJalan->total() * 100) : 0 }}%"></div>
            </div>
        </a>
        @else
        <form method="POST" action="/gudang/opname/mulai" class="bg-white rounded-3xl shadow-card p-5 border border-slate-100 space-y-3">
            @csrf
            <div>
                <div class="font-extrabold text-base text-slate-900">Mulai Sesi Opname Gudang Terpandu</div>
                <div class="text-xs text-slate-500 mt-0.5">Hitung satu per satu dengan bukti foto wajib jika ada selisih besar (&gt;5 pcs atau &gt;20%).</div>
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-slate-400 uppercase mb-1">Pilih Cakupan Opname</label>
                <select name="cakupan" class="w-full border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs font-bold text-slate-800 bg-slate-50">
                    <option value="ready_gudang">Hanya Produk yang Punya Stok Gudang Ready (&gt; 0)</option>
                    <option value="semua">Semua Produk & Varian</option>
                    @foreach($kategoris as $kt)
                        <option value="{{ $kt }}">Khusus Kategori: {{ $kt }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full py-3 rounded-2xl text-white font-extrabold text-xs shadow-sm hover:opacity-95 cursor-pointer" style="background:linear-gradient(90deg,#059669,#0d9488)">
                MULAI HITUNG OPNAME GUDANG →
            </button>
        </form>
        @endif
    </div>

    <div class="bg-white rounded-3xl shadow-card p-5 border border-slate-100">
        <div class="flex items-center justify-between mb-3">
            <b class="text-slate-900 text-sm">Riwayat Opname Gudang</b>
            <span class="text-xs text-slate-400">{{ count($riwayat) }} sesi terakhir</span>
        </div>
        @if($riwayat->isEmpty())
            <div class="text-xs text-slate-400 py-8 text-center">Belum ada sesi opname gudang yang disahkan.</div>
        @else
            <table class="w-full text-xs">
                <thead>
                    <tr class="text-left text-[11px] text-slate-400 border-b border-slate-100">
                        <th class="py-2 px-1">Sesi</th>
                        <th class="py-2 px-2">Cakupan</th>
                        <th class="py-2 px-2">Petugas</th>
                        <th class="py-2 px-2">Status</th>
                        <th class="py-2 px-2 text-right">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($riwayat as $s)
                    <tr>
                        <td class="py-2 px-1 font-extrabold text-emerald-800">#{{ $s->id }}</td>
                        <td class="py-2 px-2 font-semibold text-slate-700">{{ $s->cakupan }}</td>
                        <td class="py-2 px-2 text-slate-600">{{ $s->user->name ?? '-' }}</td>
                        <td class="py-2 px-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ {{ ucfirst($s->status) }}</span></td>
                        <td class="py-2 px-2 text-right text-slate-400">{{ $s->updated_at->format('d M, H:i') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection

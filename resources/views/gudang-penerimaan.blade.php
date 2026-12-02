@extends('layouts.gudang')
@section('title','Cek Kedatangan (QC)')
@section('content')

<h1 class="font-extrabold text-lg text-slate-900 mb-1">Cek Kedatangan (QC)</h1>
<p class="text-[11px] text-slate-500 mb-3">Periksa fisik barang yang dicatat Admin. Barang lolos otomatis masuk ke Stok Gudang Ready.</p>

<div class="flex gap-1.5 overflow-x-auto pb-2 mb-3">
    @foreach(['menunggu'=>'Antrean ('.$counts['menunggu'].')','bermasalah'=>'Masalah ('.$counts['bermasalah'].')','sesuai'=>'Sesuai ('.$counts['sesuai'].')','semua'=>'Semua ('.$counts['semua'].')'] as $k => $lbl)
    <a href="/gudang/penerimaan?tab={{ $k }}" class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-extrabold {{ $tab === $k ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600' }}" style="text-decoration:none">{{ $lbl }}</a>
    @endforeach
</div>

<div class="space-y-2.5">
    @forelse($list as $p)
    @php $sm = $p->statusMeta(); $km = $p->klaimMeta(); @endphp
    <a href="/gudang/penerimaan/{{ $p->id }}" class="block bg-white rounded-2xl shadow-card p-3.5 border border-slate-100" style="text-decoration:none">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="font-extrabold text-sm text-slate-900">{{ $p->no_surat_jalan }}</div>
                <div class="text-xs text-slate-500">{{ $p->supplier ?: 'Tanpa supplier' }} • {{ $p->items_count }} item</div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
        </div>
        @if($p->adaMasalah())
        <div class="mt-2">
            <span class="inline-block px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $km['bg'] }}">Klaim: {{ $km['label'] }}</span>
        </div>
        @endif
        <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span>{{ $p->created_at->format('d M Y, H:i') }}</span>
            <span class="font-extrabold text-emerald-700">{{ $p->status === 'dicatat' ? 'Mulai Cek QC →' : 'Lihat Detail →' }}</span>
        </div>
    </a>
    @empty
    <div class="bg-white rounded-2xl p-8 text-center text-xs text-slate-400 border border-dashed border-slate-200">
        Tidak ada surat jalan di tab ini.
    </div>
    @endforelse
</div>

@if($list->hasPages())
<div class="mt-3">{{ $list->links() }}</div>
@endif
@endsection

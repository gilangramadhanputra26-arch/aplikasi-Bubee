@extends('layouts.admin')
@section('title','Barang Masuk')
@section('back', '/admin')
@section('content')
<h1 class="font-extrabold text-lg text-slate-900 flex items-center gap-2">
    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-900 flex items-center justify-center shrink-0">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
    </span>
    <span>Barang Masuk & Klaim</span>
</h1>
<div class="text-xs text-slate-500 mb-2">Admin catat kedatangan → Tim Gudang cek fisik (QC) → lolos masuk Stok Gudang Ready.</div>
<a href="/admin/penerimaan/baru" class="flex items-center justify-center gap-2 bg-purple-900 text-white font-bold py-3 rounded-2xl text-sm mb-2 shadow-sm hover:bg-purple-800 transition" style="text-decoration:none">
    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
    <span>Catat Kedatangan Baru</span>
</a>

<div class="flex gap-1.5 overflow-x-auto pb-2 mb-2">
    @foreach(['semua'=>'Semua ('.($counts['semua']??0).')','menunggu'=>'Antre QC ('.($counts['menunggu']??0).')','klaim'=>'Klaim ('.($counts['klaim']??0).')','sesuai'=>'Sesuai ('.($counts['sesuai']??0).')'] as $tk => $tl)
        <a href="/admin/penerimaan?tab={{ $tk }}" class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-extrabold {{ ($tab ?? 'semua') === $tk ? 'bg-purple-900 text-white' : 'bg-slate-100 text-slate-600' }}" style="text-decoration:none">{{ $tl }}</a>
    @endforeach
</div>

@foreach($list as $p)
@php $sm = $p->statusMeta(); $km = $p->klaimMeta(); @endphp
<a href="/admin/penerimaan/{{ $p->id }}" class="block glass rounded-3xl shadow-card p-4 mb-2 text-sm" style="text-decoration:none">
<div class="flex justify-between items-start gap-2"><b class="text-slate-900">{{ $p->no_surat_jalan }}</b>
<span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full border {{ $sm['bg'] }}">{{ $sm['label'] }}</span></div>
<div class="text-xs text-slate-500 mt-0.5">{{ $p->supplier ?: '-' }} • {{ $p->items_count }} item • {{ $p->created_at->format('d M H:i') }}</div>
@if($p->adaMasalah())
<div class="mt-1.5"><span class="text-[10px] font-extrabold px-2 py-0.5 rounded-lg {{ $km['bg'] }}">Klaim: {{ $km['label'] }}</span></div>
@endif
</a>
@endforeach
@if($list->isEmpty())<div class="glass rounded-3xl p-6 text-center text-xs text-slate-400">Tidak ada catatan kedatangan pada tab ini.</div>@endif

<div class="mt-3">{{ $list->links() }}</div>
@endsection

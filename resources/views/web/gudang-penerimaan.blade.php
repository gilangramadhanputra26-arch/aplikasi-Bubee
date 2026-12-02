@extends('layouts.web-gudang')
@section('title','Cek Kedatangan (QC)')
@section('content')

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="font-extrabold text-2xl text-slate-900 flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            </span>
            <span>Cek Kedatangan Barang (QC Gudang)</span>
        </h1>
        <p class="text-xs text-slate-500 mt-1">Surat jalan dicatat oleh Admin. Tugas gudang: periksa fisik barang, pisahkan yang lolos & bermasalah, lalu simpan hasil QC.</p>
    </div>
</div>

{{-- TAB STATUS --}}
<div class="flex gap-2 flex-wrap mb-4">
    @php
        $tabs = [
            'menunggu' => ['Menunggu Cek QC', $counts['menunggu']],
            'bermasalah' => ['Bermasalah / Klaim', $counts['bermasalah']],
            'sesuai' => ['Sesuai (Lolos)', $counts['sesuai']],
            'semua' => ['Semua', $counts['semua']],
        ];
    @endphp
    @foreach($tabs as $key => [$label, $cnt])
    <a href="/gudang/penerimaan?tab={{ $key }}"
       class="px-4 py-2 rounded-2xl text-xs font-extrabold transition border {{ $tab === $key ? 'bg-emerald-700 text-white border-emerald-700 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-emerald-50' }}"
       style="text-decoration:none">
        {{ $label }} <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $cnt }}</span>
    </a>
    @endforeach
</div>

<div class="bg-white rounded-3xl shadow-card overflow-x-auto border border-slate-100">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500">
                <th class="px-4 py-3">No. Surat Jalan</th>
                <th class="px-4 py-3">Supplier</th>
                <th class="px-4 py-3 text-center">Item</th>
                <th class="px-4 py-3">Status QC</th>
                <th class="px-4 py-3">Status Klaim</th>
                <th class="px-4 py-3">Dicatat / Dicek</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($list as $p)
            @php
                $sm = $p->statusMeta();
                $km = $p->klaimMeta();
            @endphp
            <tr>
                <td class="px-4 py-3 font-extrabold text-slate-900">{{ $p->no_surat_jalan }}</td>
                <td class="px-4 py-3 text-xs text-slate-600">{{ $p->supplier ?: '-' }}</td>
                <td class="px-4 py-3 text-center font-bold text-xs">{{ $p->items_count }} baris</td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-extrabold border {{ $sm['bg'] }}">{{ $sm['label'] }}</span>
                </td>
                <td class="px-4 py-3">
                    @if($p->adaMasalah())
                        <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $km['bg'] }}">{{ $km['label'] }}</span>
                    @else
                        <span class="text-xs text-slate-400">—</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-xs text-slate-500">
                    <div>Admin: <b>{{ $p->user->name ?? '-' }}</b> ({{ $p->created_at->format('d M H:i') }})</div>
                    @if($p->verifier)
                        <div class="text-emerald-700">QC: <b>{{ $p->verifier->name }}</b> ({{ optional($p->verified_at)->format('d M H:i') }})</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="/gudang/penerimaan/{{ $p->id }}"
                       class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-extrabold {{ $p->status === 'dicatat' ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                       style="text-decoration:none">
                        {{ $p->status === 'dicatat' ? 'Periksa Fisik (QC) →' : 'Lihat Detail' }}
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-4 py-12 text-center text-sm text-slate-400">
                    Tidak ada data surat jalan pada tab ini.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($list->hasPages())
<div class="mt-4">{{ $list->links() }}</div>
@endif
@endsection

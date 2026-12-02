<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\OpnameItem;
use App\Models\OpnameSesi;
use App\Models\Penerimaan;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GudangController extends Controller
{
    public function dashboard()
    {
        $menungguQC = Penerimaan::where('status', 'dicatat')->count();
        $bermasalah = Penerimaan::whereIn('status', ['bermasalah', 'ditolak'])
            ->whereIn('status_klaim', ['menunggu_supplier', 'diklaim'])
            ->count();
        $totalReadyGudang = (int) ProductVariant::sum('stok_gudang');
        $skuSiapRilis = Product::where('stok_gudang', '>', 0)->count();
        $katalogMenipis = Product::where('is_active', true)->where('stok', '<=', 10)->count();

        $antrean = Penerimaan::with(['user', 'items'])
            ->withCount('items')
            ->where('status', 'dicatat')
            ->latest()
            ->take(6)
            ->get();

        $mutasiTerbaru = StockMutation::with(['product', 'variant'])
            ->where('sumber_stok', 'gudang')
            ->latest()
            ->take(8)
            ->get();

        $sesiOpnameAktif = OpnameSesi::withCount('items')
            ->where('sumber_stok', 'gudang')
            ->where('status', 'jalan')
            ->latest()
            ->first();

        return web_view('gudang-dashboard', compact(
            'menungguQC',
            'bermasalah',
            'totalReadyGudang',
            'skuSiapRilis',
            'katalogMenipis',
            'antrean',
            'mutasiTerbaru',
            'sesiOpnameAktif'
        ));
    }

    public function penerimaanIndex(Request $r)
    {
        $tab = $r->get('tab', 'menunggu');
        if (! in_array($tab, ['menunggu', 'bermasalah', 'sesuai', 'semua'], true)) {
            $tab = 'menunggu';
        }

        $counts = [
            'menunggu' => Penerimaan::where('status', 'dicatat')->count(),
            'bermasalah' => Penerimaan::whereIn('status', ['bermasalah', 'ditolak'])->count(),
            'sesuai' => Penerimaan::where('status', 'diverifikasi')->count(),
            'semua' => Penerimaan::count(),
        ];

        $list = Penerimaan::with(['user', 'verifier'])
            ->withCount('items')
            ->when($tab === 'menunggu', fn ($q) => $q->where('status', 'dicatat'))
            ->when($tab === 'bermasalah', fn ($q) => $q->whereIn('status', ['bermasalah', 'ditolak']))
            ->when($tab === 'sesuai', fn ($q) => $q->where('status', 'diverifikasi'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return web_view('gudang-penerimaan', compact('list', 'tab', 'counts'));
    }

    public function penerimaanShow(Penerimaan $penerimaan)
    {
        $penerimaan->load(['items.product', 'items.variant', 'user', 'verifier']);

        return web_view('gudang-penerimaan-detail', compact('penerimaan'));
    }

    public function penerimaanVerify(Request $r, Penerimaan $penerimaan)
    {
        return PenerimaanController::prosesVerifikasiQC($r, $penerimaan, '/gudang/penerimaan/'.$penerimaan->id);
    }

    public function stok(Request $r)
    {
        $r->validate([
            'q' => 'nullable|string|max:50',
            'filter' => 'nullable|in:semua,ready_gudang,kosong_gudang,kritis_katalog',
        ]);
        $q = $r->get('q');
        $filter = $r->get('filter', 'semua');

        $products = Product::with(['variants' => fn ($v) => $v->orderByDesc('stok_gudang')->orderBy('ukuran')])
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%$q%")
                        ->orWhere('kategori', 'like', "%$q%")
                        ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', "%$q%"));
                });
            })
            ->when($filter === 'ready_gudang', fn ($query) => $query->where('stok_gudang', '>', 0))
            ->when($filter === 'kosong_gudang', fn ($query) => $query->where('stok_gudang', '<=', 0))
            ->when($filter === 'kritis_katalog', fn ($query) => $query->where('is_active', true)->where('stok', '<=', 10))
            ->orderByDesc('stok_gudang')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $ringkas = [
            'total_gudang' => (int) ProductVariant::sum('stok_gudang'),
            'sku_ready' => Product::where('stok_gudang', '>', 0)->count(),
            'total_katalog' => (int) ProductVariant::sum('stok'),
            'kritis_katalog' => Product::where('is_active', true)->where('stok', '<=', 10)->count(),
        ];

        return web_view('gudang-stok', compact('products', 'ringkas', 'q', 'filter'));
    }

    // ===== STOCK OPNAME KHUSUS KANTONG STOK GUDANG READY =====
    public function opname()
    {
        $kategoris = Product::whereNotNull('kategori')->where('kategori', '!=', '')->distinct()->pluck('kategori');
        $sesiJalan = OpnameSesi::withCount('items')
            ->where('sumber_stok', 'gudang')
            ->where('status', 'jalan')
            ->latest()
            ->first();
        $riwayat = OpnameSesi::with('user')
            ->withCount('items')
            ->where('sumber_stok', 'gudang')
            ->where('status', '!=', 'jalan')
            ->latest()
            ->take(10)
            ->get();

        return web_view('gudang-opname', compact('kategoris', 'sesiJalan', 'riwayat'));
    }

    public function opnameMulai(Request $r)
    {
        $r->validate(['cakupan' => 'nullable|string|max:50']);
        $cakupan = $r->get('cakupan', 'semua');

        if ($jalan = OpnameSesi::where('sumber_stok', 'gudang')->where('status', 'jalan')->latest()->first()) {
            return redirect('/gudang/opname/'.$jalan->id)->with('ok', 'Sesi opname gudang #'.$jalan->id.' masih berjalan, silakan lanjutkan.');
        }

        $varian = ProductVariant::whereHas('product', fn ($q) => $q
            ->when($cakupan === 'ready_gudang', fn ($x) => $x->where('stok_gudang', '>', 0))
            ->when(! in_array($cakupan, ['semua', 'ready_gudang'], true), fn ($x) => $x->where('kategori', $cakupan)))
            ->orderBy('product_id')
            ->get();

        if ($varian->isEmpty()) {
            return back()->withErrors(['cakupan' => 'Tidak ada varian pada cakupan ini untuk diopname.']);
        }

        $sesi = DB::transaction(function () use ($cakupan, $varian) {
            $sesi = OpnameSesi::create([
                'user_id' => Auth::id(),
                'cakupan' => $cakupan,
                'sumber_stok' => 'gudang',
                'status' => 'jalan',
            ]);
            foreach ($varian as $v) {
                OpnameItem::create([
                    'sesi_id' => $sesi->id,
                    'variant_id' => $v->id,
                    'snapshot' => (int) $v->stok_gudang,
                ]);
            }

            return $sesi;
        });

        ActivityLog::catat('gudang_opname_mulai', 'Sesi Gudang #'.$sesi->id, 'Cakupan: '.$cakupan, 'stok', null, '/gudang/opname/'.$sesi->id);

        return redirect('/gudang/opname/'.$sesi->id)->with('ok', 'Sesi opname stok gudang #'.$sesi->id.' dimulai.');
    }

    protected function sesiGudangJalan(OpnameSesi $sesi): OpnameSesi
    {
        abort_unless($sesi->status === 'jalan' && $sesi->sumber_stok === 'gudang', 404);

        return $sesi->load(['items.variant.product']);
    }

    public function opnameHitung(Request $r, OpnameSesi $sesi)
    {
        $sesi = $this->sesiGudangJalan($sesi);
        $ids = $sesi->items->pluck('variant.product_id')->filter()->unique()->values();
        $products = Product::with('variants')->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids->all()))
            ->values();
        $pos = max(0, min((int) $r->get('p', 0), max(0, $products->count() - 1)));
        if ($r->get('belum')) {
            foreach ($products as $i => $p) {
                $idVarian = $p->variants->pluck('id')->all();
                $kosong = $sesi->items->whereIn('variant_id', $idVarian)->whereNull('fisik')->count();
                if ($kosong > 0) {
                    $pos = $i;
                    break;
                }
            }
        }
        $product = $products->get($pos);
        $itemMap = $sesi->items->keyBy('variant_id');

        return web_view('gudang-opname-hitung', compact('sesi', 'products', 'product', 'pos', 'itemMap'));
    }

    public function opnameHitungSimpan(Request $r, OpnameSesi $sesi)
    {
        $sesi = $this->sesiGudangJalan($sesi);
        $r->validate(['fisik' => 'nullable|array', 'fisik.*' => 'nullable|integer|min:0']);
        $boleh = $sesi->items->pluck('variant_id')->map(fn ($id) => (int) $id)->all();

        foreach ((array) $r->fisik as $vid => $fisik) {
            if (! in_array((int) $vid, $boleh, true) || $fisik === null || $fisik === '') {
                continue;
            }
            OpnameItem::where('sesi_id', $sesi->id)->where('variant_id', (int) $vid)->update(['fisik' => (int) $fisik]);
        }

        $sisa = OpnameItem::where('sesi_id', $sesi->id)->whereNull('fisik')->count();
        if ($sisa === 0) {
            return redirect('/gudang/opname/'.$sesi->id.'/review')->with('ok', 'Semua varian gudang terhitung. Cek selisih lalu sahkan.');
        }

        return redirect('/gudang/opname/'.$sesi->id.'?p='.(int) $r->get('next', 0).'&belum=1')->with('ok', "Tersimpan. Sisa $sisa varian.");
    }

    public function opnameReview(OpnameSesi $sesi)
    {
        $sesi = $this->sesiGudangJalan($sesi);
        $items = $sesi->items()->with('variant.product')->whereNotNull('fisik')->get();
        $beda = $items->filter(fn ($it) => $it->selisih() !== 0)->values();
        $kosong = $sesi->items()->whereNull('fisik')->count();

        return web_view('gudang-opname-review', compact('sesi', 'items', 'beda', 'kosong'));
    }

    public function opnameSahkan(Request $r, OpnameSesi $sesi)
    {
        $sesi = $this->sesiGudangJalan($sesi);
        $items = $sesi->items()->with('variant')->whereNotNull('fisik')->get();
        if (OpnameItem::where('sesi_id', $sesi->id)->whereNull('fisik')->exists()) {
            return back()->withErrors(['fisik' => 'Masih ada varian yang belum dihitung. Lengkapi dulu atau batalkan sesi.']);
        }

        $besar = $items->filter(fn ($it) => $it->besar())->values();
        $r->validate(['foto' => 'nullable|array', 'foto.*' => 'nullable|image|max:2048']);
        foreach ($besar as $it) {
            $ada = $it->foto || ($r->file('foto') && isset($r->file('foto')[$it->variant_id]));
            if (! $ada) {
                return back()->withErrors(['foto' => 'Selisih besar wajib unggah foto bukti rak ('.($it->variant?->label() ?? '#'.$it->variant_id).').']);
            }
        }

        return DB::transaction(function () use ($r, $sesi, $items) {
            $freshSesi = OpnameSesi::lockForUpdate()->findOrFail($sesi->id);
            if ($freshSesi->status !== 'jalan') {
                return redirect('/gudang/opname')->with('ok', 'Sesi opname ini sudah disahkan sebelumnya.');
            }

            $diubah = 0;
            $files = $r->file('foto', []);
            foreach ($items as $it) {
                $v = ProductVariant::lockForUpdate()->find($it->variant_id);
                if (! $v) {
                    continue;
                }
                if (isset($files[$it->variant_id])) {
                    $it->update(['foto' => $files[$it->variant_id]->store('opname', 'public')]);
                }
                if ((int) $v->stok_gudang === (int) $it->fisik) {
                    continue;
                }
                $sebelum = (int) $v->stok_gudang;
                $v->update(['stok_gudang' => (int) $it->fisik]);
                StockMutation::create([
                    'product_id' => $v->product_id,
                    'variant_id' => $v->id,
                    'tipe' => $it->fisik >= $sebelum ? 'masuk' : 'keluar',
                    'sumber_stok' => 'gudang',
                    'qty' => abs($it->fisik - $sebelum),
                    'stok_sebelum' => $sebelum,
                    'stok_sesudah' => (int) $it->fisik,
                    'keterangan' => 'Opname Gudang sesi #'.$sesi->id.' (snapshot '.$it->snapshot.', oleh '.Auth::user()->name.')',
                ]);
                $diubah++;
            }

            $freshSesi->update(['status' => 'selesai']);
            ActivityLog::catat('gudang_opname_sahkan', 'Sesi Gudang #'.$sesi->id, "$diubah varian stok gudang disesuaikan", 'stok', null, '/gudang/opname');

            return redirect('/gudang/opname')->with('ok', "Opname gudang sesi #{$sesi->id} disahkan: $diubah varian disesuaikan ✅");
        });
    }

    public function opnameBatal(OpnameSesi $sesi)
    {
        abort_unless($sesi->status === 'jalan' && $sesi->sumber_stok === 'gudang', 404);
        $sesi->items()->delete();
        $sesi->delete();
        ActivityLog::catat('gudang_opname_batal', 'Sesi Gudang #'.$sesi->id, null, 'stok', null, '/gudang/opname');

        return redirect('/gudang/opname')->with('ok', 'Sesi opname gudang dibatalkan, stok tidak berubah.');
    }

    // ===== LAPOR STOK KELUAR MANUAL (KHUSUS KANTONG STOK GUDANG READY) =====
    public function stokKeluarForm()
    {
        $products = Product::with(['variants' => fn ($v) => $v->where('stok_gudang', '>', 0)->orderBy('ukuran')])
            ->where('stok_gudang', '>', 0)
            ->orderBy('nama')
            ->get();

        return web_view('gudang-stok-keluar', compact('products'));
    }

    public function stokKeluarStore(Request $r)
    {
        $r->validate([
            'variant_id' => 'required|exists:product_variants,id',
            'qty' => 'required|integer|min:1|max:100000',
            'alasan' => 'required|in:rusak,hilang,sample,lainnya',
            'catatan' => 'nullable|max:200',
        ]);

        return DB::transaction(function () use ($r) {
            $v = ProductVariant::lockForUpdate()->find($r->variant_id);
            if (! $v || (int) $v->stok_gudang < (int) $r->qty) {
                return back()->withErrors(['qty' => 'Stok gudang ready '.($v?->label() ?? '').' tidak cukup (tersedia '.($v->stok_gudang ?? 0).' pcs).'])->withInput();
            }

            $sebelum = (int) $v->stok_gudang;
            $qty = (int) $r->qty;
            $v->stok_gudang = $sebelum - $qty;
            $v->save(); // booted() otomatis syncStok()

            StockMutation::create([
                'product_id' => $v->product_id,
                'variant_id' => $v->id,
                'tipe' => 'keluar',
                'sumber_stok' => 'gudang',
                'qty' => $qty,
                'stok_sebelum' => $sebelum,
                'stok_sesudah' => $sebelum - $qty,
                'keterangan' => 'Keluar Gudang ['.$r->alasan.'] oleh '.Auth::user()->name.($r->catatan ? ' — '.$r->catatan : ''),
            ]);

            ActivityLog::catat('gudang_stok_keluar', $v->product->nama ?? '', $v->label().' −'.$qty.' ['.$r->alasan.']', 'stok', 'waspada', '/gudang/mutasi');

            return redirect('/gudang/mutasi')->with('ok', 'Stok gudang keluar '.$qty.' pcs ('.$v->label().') berhasil dicatat ✅');
        });
    }

    // ===== RIWAYAT MUTASI STOK (READ-ONLY) =====
    public function mutasi(Request $r)
    {
        $r->validate([
            'q' => 'nullable|string|max:50',
            'sumber' => 'nullable|in:semua,gudang,katalog',
        ]);
        $q = $r->get('q');
        $sumber = $r->get('sumber', 'gudang');

        $mutasi = StockMutation::with(['product', 'variant'])
            ->when($sumber !== 'semua', fn ($x) => $x->where('sumber_stok', $sumber))
            ->when($q, fn ($x) => $x->where(function ($w) use ($q) {
                $w->where('keterangan', 'like', "%$q%")
                    ->orWhereHas('product', fn ($p) => $p->where('nama', 'like', "%$q%"));
            }))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return web_view('gudang-mutasi', compact('mutasi', 'q', 'sumber'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use App\Services\WaNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenerimaanController extends Controller
{
    public function index(Request $r)
    {
        $tab = $r->get('tab', 'semua');
        if (! in_array($tab, ['semua', 'menunggu', 'klaim', 'sesuai'], true)) {
            $tab = 'semua';
        }

        $counts = [
            'semua' => Penerimaan::count(),
            'menunggu' => Penerimaan::where('status', 'dicatat')->count(),
            'klaim' => Penerimaan::whereIn('status', ['bermasalah', 'ditolak'])->count(),
            'sesuai' => Penerimaan::where('status', 'diverifikasi')->count(),
        ];

        $list = Penerimaan::with(['user', 'verifier'])
            ->withCount('items')
            ->when($tab === 'menunggu', fn ($q) => $q->where('status', 'dicatat'))
            ->when($tab === 'klaim', fn ($q) => $q->whereIn('status', ['bermasalah', 'ditolak']))
            ->when($tab === 'sesuai', fn ($q) => $q->where('status', 'diverifikasi'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return web_view('admin-penerimaan', compact('list', 'tab', 'counts'));
    }

    public function create()
    {
        $products = Product::with('variants')->orderBy('nama')->get();

        return web_view('penerimaan-form', compact('products'));
    }

    public function store(Request $r)
    {
        $r->validate([
            'no_surat_jalan' => 'required|max:50',
            'supplier' => 'nullable|max:100',
            'items' => 'required|array|min:1|max:50',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty_klaim' => 'required|integer|min:1|max:100000',
            'items.*.is_baru' => 'nullable|boolean',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.nama_baru' => 'nullable|max:100',
            'items.*.harga_enduser' => 'nullable|integer|min:0',
            'items.*.harga_reseller' => 'nullable|integer|min:0',
        ]);
        $bersih = [];
        foreach ($r->items as $idx => $it) {
            $isBaru = ! empty($it['is_baru']);
            if ($isBaru) {
                if (empty(trim($it['nama_baru'] ?? ''))) {
                    return back()->withErrors(['items' => 'Baris '.($idx + 1).': nama barang baru wajib diisi.'])->withInput();
                }
            } elseif (empty($it['product_id'])) {
                return back()->withErrors(['items' => 'Baris '.($idx + 1).': pilih barang yang sudah ada ATAU centang "barang baru".'])->withInput();
            }
            if (! empty($it['variant_id']) && empty($isBaru)) {
                $ok = ProductVariant::where('id', $it['variant_id'])->where('product_id', $it['product_id'])->exists();
                if (! $ok) {
                    return back()->withErrors(['items' => 'Baris '.($idx + 1).': varian tidak cocok dengan barangnya.'])->withInput();
                }
            }
            $bersih[] = $it + ['_is_baru' => $isBaru];
        }

        $p = DB::transaction(function () use ($r, $bersih) {
            $p = Penerimaan::create([
                'user_id' => Auth::id(),
                'no_surat_jalan' => $r->no_surat_jalan,
                'supplier' => $r->supplier,
                'status' => 'dicatat',
                'status_klaim' => 'tidak_ada',
            ]);
            foreach ($bersih as $it) {
                $productId = $it['product_id'] ?? null;
                $variantId = $it['variant_id'] ?? null;
                if (! empty($it['_is_baru'])) {
                    // Barang baru: otomatis DRAFT (is_active = false), stok katalog = 0, stok gudang = 0.
                    // Tidak tampil di pembeli sampai QC gudang lolos & Admin merilis ke katalog!
                    $produk = Product::create([
                        'nama' => trim($it['nama_baru']),
                        'deskripsi' => 'Dibuat dari catat kedatangan '.$r->no_surat_jalan,
                        'kategori' => 'Tumbler',
                        'berat_gram' => 250,
                        'stok' => 0,
                        'stok_gudang' => 0,
                        'harga_enduser' => (int) ($it['harga_enduser'] ?? 0),
                        'harga_reseller' => (int) ($it['harga_reseller'] ?? $it['harga_enduser'] ?? 0),
                        'min_reseller' => 6,
                        'is_active' => false,
                    ]);
                    $productId = $produk->id;
                    $variantId = $produk->variants()->create([
                        'ukuran' => 'All Size',
                        'warna' => '-',
                        'stok' => 0,
                        'stok_gudang' => 0,
                        'sku' => 'BB-'.$produk->id.'-1',
                    ])->id;
                }
                PenerimaanItem::create([
                    'penerimaan_id' => $p->id,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'qty_klaim' => (int) $it['qty_klaim'],
                ]);
            }

            return $p;
        });

        ActivityLog::catat('terima_catat', $p->no_surat_jalan, count($bersih).' item (menunggu cek QC gudang)', 'stok', null, '/admin/penerimaan/'.$p->id);

        return redirect('/admin/penerimaan/'.$p->id)->with('ok', 'Kedatangan dicatat! Menunggu pengecekan fisik (QC) oleh tim Gudang. Stok katalog belum berubah.');
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load(['items.product', 'items.variant', 'user', 'verifier']);

        return web_view('penerimaan-verifikasi', compact('penerimaan'));
    }

    public function verify(Request $r, Penerimaan $penerimaan)
    {
        return self::prosesVerifikasiQC($r, $penerimaan, '/admin/penerimaan/'.$penerimaan->id);
    }

    /**
     * Mesin QC Bersama (dipanggil dari Portal Gudang maupun Admin).
     * Pendekatan 2: Barang lolos masuk ke kantong `stok_gudang` (Ready Gudang), BUKAN langsung ke katalog pembeli.
     */
    public static function prosesVerifikasiQC(Request $r, Penerimaan $penerimaan, string $redirectUrl)
    {
        if ($penerimaan->status !== 'dicatat') {
            return redirect($redirectUrl)->withErrors(['hasil' => 'Surat jalan ini sudah diverifikasi sebelumnya.']);
        }

        $r->validate([
            'hasil' => 'required|array',
            'hasil.*.lolos' => 'required|integer|min:0|max:100000',
            'hasil.*.rusak' => 'nullable|integer|min:0|max:100000',
            'hasil.*.kurang' => 'nullable|integer|min:0|max:100000',
            'hasil.*.salah' => 'nullable|integer|min:0|max:100000',
            'hasil.*.lebih' => 'nullable|integer|min:0|max:100000',
            'hasil.*.catatan' => 'nullable|max:200',
            'foto_bukti' => 'nullable|array',
            'foto_bukti.*' => 'nullable|image|max:2048',
        ]);

        $items = $penerimaan->items()->with(['product', 'variant'])->get();
        foreach ($items as $it) {
            $h = $r->hasil[$it->id] ?? null;
            if (! $h) {
                return back()->withErrors(['hasil' => 'Data hasil QC untuk '.($it->product->nama ?? 'item #'.$it->id).' belum lengkap.'])->withInput();
            }
            $lolos = (int) ($h['lolos'] ?? 0);
            $rusak = (int) ($h['rusak'] ?? 0);
            $kurang = (int) ($h['kurang'] ?? 0);
            $salah = (int) ($h['salah'] ?? 0);
            $totalDicek = $lolos + $rusak + $kurang + $salah;

            if ($totalDicek !== (int) $it->qty_klaim) {
                $nama = ($it->product->nama ?? 'Barang').($it->variant ? ' ('.$it->variant->label().')' : '');

                return back()->withErrors([
                    'hasil' => "{$nama}: Total Lolos ({$lolos}) + Rusak ({$rusak}) + Kurang ({$kurang}) + Salah ({$salah}) = {$totalDicek}, harus pas sama dengan klaim surat jalan ({$it->qty_klaim}).",
                ])->withInput();
            }
        }

        $ringkas = DB::transaction(function () use ($r, $penerimaan, $items) {
            $fresh = Penerimaan::lockForUpdate()->findOrFail($penerimaan->id);
            if ($fresh->status !== 'dicatat') {
                return null;
            }

            $files = $r->file('foto_bukti', []);
            $totalLolos = 0;
            $totalRusak = 0;
            $totalKurang = 0;
            $totalSalah = 0;
            $totalLebih = 0;
            $petugas = Auth::user()->name ?? 'Gudang';

            foreach ($items as $it) {
                $h = $r->hasil[$it->id];
                $lolos = (int) ($h['lolos'] ?? 0);
                $rusak = (int) ($h['rusak'] ?? 0);
                $kurang = (int) ($h['kurang'] ?? 0);
                $salah = (int) ($h['salah'] ?? 0);
                $lebih = (int) ($h['lebih'] ?? 0);
                $fotoPath = $it->foto_bukti;

                if (isset($files[$it->id])) {
                    $fotoPath = $files[$it->id]->store('penerimaan', 'public');
                }

                $it->update([
                    'qty_lolos' => $lolos,
                    'qty_rusak' => $rusak,
                    'qty_kurang' => $kurang,
                    'qty_salah' => $salah,
                    'qty_lebih' => $lebih,
                    'catatan' => $h['catatan'] ?? null,
                    'foto_bukti' => $fotoPath,
                ]);

                $totalLolos += $lolos;
                $totalRusak += $rusak;
                $totalKurang += $kurang;
                $totalSalah += $salah;
                $totalLebih += $lebih;

                // Hanya qty_lolos yang masuk ke KANTONG STOK GUDANG READY (bukan katalog pembeli!)
                if ($lolos > 0 && $it->variant_id) {
                    $v = ProductVariant::lockForUpdate()->find($it->variant_id);
                    if ($v) {
                        $sebelum = (int) $v->stok_gudang;
                        $v->stok_gudang = $sebelum + $lolos;
                        $v->save(); // booted() otomatis syncStok() produk induk
                        StockMutation::create([
                            'product_id' => $it->product_id,
                            'variant_id' => $v->id,
                            'tipe' => 'masuk',
                            'sumber_stok' => 'gudang',
                            'qty' => $lolos,
                            'stok_sebelum' => $sebelum,
                            'stok_sesudah' => $sebelum + $lolos,
                            'keterangan' => 'QC Lolos '.$fresh->no_surat_jalan.' (oleh '.$petugas.')',
                        ]);
                    }
                } elseif ($lolos > 0) {
                    $prod = Product::lockForUpdate()->find($it->product_id);
                    if ($prod) {
                        $sebelum = (int) $prod->stok_gudang;
                        $prod->stok_gudang = $sebelum + $lolos;
                        $prod->save();
                        StockMutation::create([
                            'product_id' => $prod->id,
                            'tipe' => 'masuk',
                            'sumber_stok' => 'gudang',
                            'qty' => $lolos,
                            'stok_sebelum' => $sebelum,
                            'stok_sesudah' => $sebelum + $lolos,
                            'keterangan' => 'QC Lolos '.$fresh->no_surat_jalan.' (oleh '.$petugas.')',
                        ]);
                    }
                }
            }

            $totalMasalah = $totalRusak + $totalKurang + $totalSalah;
            if ($totalMasalah === 0 && $totalLebih === 0) {
                $statusBaru = 'diverifikasi';
                $statusKlaim = 'tidak_ada';
            } elseif ($totalLolos > 0) {
                $statusBaru = 'bermasalah';
                $statusKlaim = 'menunggu_supplier';
            } else {
                $statusBaru = 'ditolak';
                $statusKlaim = 'menunggu_supplier';
            }

            $fresh->update([
                'status' => $statusBaru,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'status_klaim' => $statusKlaim,
            ]);

            return [
                'status' => $statusBaru,
                'lolos' => $totalLolos,
                'rusak' => $totalRusak,
                'kurang' => $totalKurang,
                'salah' => $totalSalah,
                'lebih' => $totalLebih,
            ];
        });

        if ($ringkas === null) {
            return redirect($redirectUrl)->with('ok', 'Surat jalan ini sudah diverifikasi sebelumnya.');
        }

        $pFresh = $penerimaan->fresh();
        WaNotifier::penerimaanHasilQC($pFresh);

        $ket = "Lolos {$ringkas['lolos']} ke Stok Gudang";
        if ($ringkas['rusak'] > 0) {
            $ket .= ", Rusak {$ringkas['rusak']}";
        }
        if ($ringkas['kurang'] > 0) {
            $ket .= ", Kurang {$ringkas['kurang']}";
        }
        if ($ringkas['salah'] > 0) {
            $ket .= ", Salah {$ringkas['salah']}";
        }
        if ($ringkas['lebih'] > 0) {
            $ket .= ", Lebih +{$ringkas['lebih']}";
        }

        $level = $ringkas['status'] === 'diverifikasi' ? 'info' : 'waspada';
        ActivityLog::catat('terima_verifikasi', $pFresh->no_surat_jalan, $ket, 'stok', $level, '/admin/penerimaan/'.$pFresh->id);

        $pesan = match ($ringkas['status']) {
            'diverifikasi' => "QC Sesuai ✅ {$ringkas['lolos']} pcs otomatis masuk ke Stok Gudang Ready (menunggu Admin rilis ke katalog).",
            'bermasalah' => "QC Diterima Sebagian ⚠️ {$ringkas['lolos']} pcs masuk Stok Gudang Ready; ketidaksesuaian otomatis dilaporkan ke Admin sebagai Klaim Supplier.",
            default => 'QC Ditolak Semua ❌ 0 pcs masuk stok; tiket Klaim Supplier otomatis dibuat untuk Admin.',
        };

        return redirect($redirectUrl)->with('ok', $pesan);
    }

    public function updateKlaim(Request $r, Penerimaan $penerimaan)
    {
        $r->validate([
            'status_klaim' => 'required|in:menunggu_supplier,diklaim,diganti_barang,refund_potong_tagihan,selesai',
            'catatan_klaim' => 'nullable|max:500',
        ]);

        $penerimaan->update([
            'status_klaim' => $r->status_klaim,
            'catatan_klaim' => $r->catatan_klaim,
            'tindak_lanjut_at' => now(),
        ]);

        ActivityLog::catat('klaim_supplier', $penerimaan->no_surat_jalan, 'Status klaim → '.$r->status_klaim, 'stok', null, '/admin/penerimaan/'.$penerimaan->id);

        return back()->with('ok', 'Status tindak lanjut klaim supplier diperbarui ✅');
    }

    public function destroy(Penerimaan $penerimaan)
    {
        abort_unless($penerimaan->status === 'dicatat', 400);
        $penerimaan->items()->delete();
        $penerimaan->delete();

        return redirect('/admin/penerimaan')->with('ok', 'Catatan kedatangan dibatalkan (stok tak berubah).');
    }
}

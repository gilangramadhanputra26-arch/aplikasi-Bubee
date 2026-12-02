<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\WaNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenerimaanController extends Controller
{
    public function index(Request $r)
    {
        $r->validate([
            'q' => 'nullable|string|max:80',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
            'tab' => 'nullable|in:semua,menunggu,klaim,sesuai',
        ]);

        $tab = $r->get('tab', 'semua');
        if (! in_array($tab, ['semua', 'menunggu', 'klaim', 'sesuai'], true)) {
            $tab = 'semua';
        }
        $q = trim((string) $r->get('q', ''));
        $dari = $r->get('dari');
        $sampai = $r->get('sampai');

        $baseQuery = fn () => Penerimaan::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('no_surat_jalan', 'like', "%{$q}%")
                        ->orWhere('supplier', 'like', "%{$q}%")
                        ->orWhere('catatan_admin', 'like', "%{$q}%")
                        ->orWhereHas('items.product', fn ($p) => $p->where('nama', 'like', "%{$q}%"));
                });
            })
            ->when($dari, fn ($query) => $query->where('created_at', '>=', $dari.' 00:00:00'))
            ->when($sampai, fn ($query) => $query->where('created_at', '<=', $sampai.' 23:59:59'));

        $counts = [
            'semua' => $baseQuery()->count(),
            'menunggu' => $baseQuery()->where('status', 'dicatat')->count(),
            'klaim' => $baseQuery()->whereIn('status', ['bermasalah', 'ditolak'])->count(),
            'sesuai' => $baseQuery()->where('status', 'diverifikasi')->count(),
        ];

        $list = $baseQuery()
            ->with(['user', 'assignee', 'verifier'])
            ->withCount('items')
            ->when($tab === 'menunggu', fn ($x) => $x->where('status', 'dicatat'))
            ->when($tab === 'klaim', fn ($x) => $x->whereIn('status', ['bermasalah', 'ditolak']))
            ->when($tab === 'sesuai', fn ($x) => $x->where('status', 'diverifikasi'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return web_view('admin-penerimaan', compact('list', 'tab', 'counts', 'q', 'dari', 'sampai'));
    }

    public function create()
    {
        $products = Product::with('variants')->orderBy('nama')->get();
        $staffGudang = User::where('role', 'gudang')->orderBy('name')->get();

        return web_view('penerimaan-form', compact('products', 'staffGudang'));
    }

    public function store(Request $r)
    {
        $r->validate([
            'no_surat_jalan' => 'required|max:50',
            'supplier' => 'nullable|max:100',
            'assigned_to' => 'nullable|exists:users,id',
            'catatan_admin' => 'nullable|string|max:500',
            'foto_surat_jalan' => 'nullable|image|max:2048',
            'blind_count' => 'nullable|boolean',
            'items' => 'required|array|min:1|max:50',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.qty_klaim' => 'required|integer|min:1|max:100000',
            'items.*.is_baru' => 'nullable|boolean',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.nama_baru' => 'nullable|max:100',
            'items.*.harga_enduser' => 'nullable|integer|min:0',
            'items.*.harga_reseller' => 'nullable|integer|min:0',
        ]);

        if ($r->filled('assigned_to')) {
            $isGudang = User::where('id', $r->assigned_to)->where('role', 'gudang')->exists();
            if (! $isGudang) {
                return back()->withErrors(['assigned_to' => 'Petugas yang ditugaskan harus memiliki role Gudang.'])->withInput();
            }
        }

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

        $fotoSjPath = $r->hasFile('foto_surat_jalan')
            ? $r->file('foto_surat_jalan')->store('surat-jalan', 'public')
            : null;
        $blindCount = $r->has('blind_count') ? $r->boolean('blind_count') : false;

        $p = DB::transaction(function () use ($r, $bersih, $fotoSjPath, $blindCount) {
            $p = Penerimaan::create([
                'user_id' => Auth::id(),
                'assigned_to' => $r->filled('assigned_to') ? (int) $r->assigned_to : null,
                'no_surat_jalan' => $r->no_surat_jalan,
                'supplier' => $r->supplier,
                'catatan_admin' => $r->catatan_admin ?: null,
                'foto_surat_jalan' => $fotoSjPath,
                'status' => 'dicatat',
                'blind_count' => $blindCount,
                'status_klaim' => 'tidak_ada',
            ]);
            foreach ($bersih as $it) {
                $productId = $it['product_id'] ?? null;
                $variantId = $it['variant_id'] ?? null;
                if (! empty($it['_is_baru'])) {
                    // Barang baru: otomatis DRAFT (is_active = false), stok katalog = 0, stok gudang = 0.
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

        // Kirim Notifikasi Real-Time Langsung di Aplikasi ke Staff Gudang (100% gratis, tanpa bocorkan qty saat Blind Count!)
        $modeLabel = $p->blind_count ? '🔒 Mode Blind Count' : 'Mode Normal';
        $pesanNotif = "Surat jalan {$p->no_surat_jalan} (".($p->supplier ?: 'Supplier').") • ".count($bersih)." jenis barang ({$modeLabel})."
            .($p->catatan_admin ? " Instruksi: {$p->catatan_admin}" : ' Silakan lakukan pengecekan fisik sekarang.');

        if ($p->assigned_to) {
            AppNotification::kirimKeUser(
                (int) $p->assigned_to,
                'tugas_qc',
                '📦 Tugas Cek Kedatangan Baru: '.$p->no_surat_jalan,
                $pesanNotif,
                '/gudang/penerimaan/'.$p->id,
                'waspada'
            );
        } else {
            AppNotification::kirimKeRole(
                'gudang',
                'tugas_qc',
                '📦 Kedatangan Barang Baru: '.$p->no_surat_jalan,
                $pesanNotif,
                '/gudang/penerimaan/'.$p->id,
                'waspada'
            );
        }

        ActivityLog::catat('terima_catat', $p->no_surat_jalan, count($bersih).' item ('.$modeLabel.', menunggu cek QC gudang)', 'stok', null, '/admin/penerimaan/'.$p->id);

        return redirect('/admin/penerimaan/'.$p->id)->with('ok', 'Kedatangan dicatat & notifikasi langsung dikirim ke Portal Gudang! Stok katalog belum berubah.');
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load(['items.product', 'items.variant', 'user', 'assignee', 'verifier']);

        return web_view('penerimaan-verifikasi', compact('penerimaan'));
    }

    public function verify(Request $r, Penerimaan $penerimaan)
    {
        return self::prosesVerifikasiQC($r, $penerimaan, '/admin/penerimaan/'.$penerimaan->id);
    }

    /**
     * Mesin QC Bersama (dipanggil dari Portal Gudang maupun Admin).
     * Opsi 3+ Anti-Curang:
     * - Proteksi PIC (assigned_to)
     * - Mode Blind Count (server menghitung Kurang/Lebih otomatis & stok masuk dibatasi maks klaim agar tidak bisa di-markup)
     * - Foto Bukti WAJIB bila ada Rusak > 0 atau Salah > 0
     * - Notifikasi In-App Real-Time ke Admin + WA opsional
     */
    public static function prosesVerifikasiQC(Request $r, Penerimaan $penerimaan, string $redirectUrl)
    {
        abort_unless($penerimaan->bolehDiaksesGudang(Auth::user()), 403, 'Surat jalan ini ditugaskan ke petugas gudang lain.');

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
        $files = $r->file('foto_bukti', []);
        $computed = [];

        foreach ($items as $it) {
            $h = $r->hasil[$it->id] ?? null;
            if (! $h) {
                return back()->withErrors(['hasil' => 'Data hasil QC untuk '.($it->product->nama ?? 'item #'.$it->id).' belum lengkap.'])->withInput();
            }

            $nama = ($it->product->nama ?? 'Barang').($it->variant ? ' ('.$it->variant->label().')' : '');
            $fisikBagus = (int) ($h['lolos'] ?? 0);
            $rusak = (int) ($h['rusak'] ?? 0);
            $salah = (int) ($h['salah'] ?? 0);
            $klaim = (int) $it->qty_klaim;

            if ($penerimaan->blind_count) {
                // PENGAMAN ANTI-CURANG #1 (BLIND COUNT):
                // Server menghitung otomatis Kurang & Lebih dari hasil hitungan fisik nyata.
                // Stok masuk dibatasi maksimal (klaim - rusak - salah) agar tidak bisa menggelembungkan stok sebelum Admin konfirmasi kelebihan.
                $totalFisik = $fisikBagus + $rusak + $salah;
                if ($totalFisik < $klaim) {
                    $lolos = $fisikBagus;
                    $kurang = $klaim - $totalFisik;
                    $lebih = 0;
                } elseif ($totalFisik > $klaim) {
                    $lebih = $totalFisik - $klaim;
                    $kurang = 0;
                    $lolos = min($fisikBagus, max(0, $klaim - $rusak - $salah));
                } else {
                    $lolos = $fisikBagus;
                    $kurang = 0;
                    $lebih = 0;
                }
            } else {
                $lolos = $fisikBagus;
                $kurang = (int) ($h['kurang'] ?? 0);
                $lebih = (int) ($h['lebih'] ?? 0);
                $totalDicek = $lolos + $rusak + $kurang + $salah;

                if ($totalDicek !== $klaim) {
                    return back()->withErrors([
                        'hasil' => "{$nama}: Total Lolos ({$lolos}) + Rusak ({$rusak}) + Kurang ({$kurang}) + Salah ({$salah}) = {$totalDicek}, harus pas sama dengan klaim surat jalan ({$klaim}).",
                    ])->withInput();
                }
            }

            // PENGAMAN ANTI-CURANG #2: Wajib unggah foto bukti bila ada barang Rusak / Salah
            if (($rusak > 0 || $salah > 0) && empty($files[$it->id]) && empty($it->foto_bukti)) {
                return back()->withErrors([
                    'foto_bukti' => "{$nama}: Wajib unggah foto bukti karena tercatat ada barang Rusak ({$rusak}) atau Salah ({$salah}).",
                ])->withInput();
            }

            $computed[$it->id] = [
                'lolos' => $lolos,
                'rusak' => $rusak,
                'kurang' => $kurang,
                'salah' => $salah,
                'lebih' => $lebih,
                'catatan' => $h['catatan'] ?? null,
            ];
        }

        $ringkas = DB::transaction(function () use ($penerimaan, $items, $files, $computed) {
            $fresh = Penerimaan::lockForUpdate()->findOrFail($penerimaan->id);
            if ($fresh->status !== 'dicatat') {
                return null;
            }

            $totalLolos = 0;
            $totalRusak = 0;
            $totalKurang = 0;
            $totalSalah = 0;
            $totalLebih = 0;
            $petugas = Auth::user()->name ?? 'Gudang';

            foreach ($items as $it) {
                $c = $computed[$it->id];
                $fotoPath = $it->foto_bukti;

                if (isset($files[$it->id])) {
                    $fotoPath = $files[$it->id]->store('penerimaan', 'public');
                }

                $it->update([
                    'qty_lolos' => $c['lolos'],
                    'qty_rusak' => $c['rusak'],
                    'qty_kurang' => $c['kurang'],
                    'qty_salah' => $c['salah'],
                    'qty_lebih' => $c['lebih'],
                    'catatan' => $c['catatan'],
                    'foto_bukti' => $fotoPath,
                ]);

                $totalLolos += $c['lolos'];
                $totalRusak += $c['rusak'];
                $totalKurang += $c['kurang'];
                $totalSalah += $c['salah'];
                $totalLebih += $c['lebih'];

                // Hanya qty_lolos yang masuk ke KANTONG STOK GUDANG READY (bukan katalog pembeli!)
                if ($c['lolos'] > 0 && $it->variant_id) {
                    $v = ProductVariant::lockForUpdate()->find($it->variant_id);
                    if ($v) {
                        $sebelum = (int) $v->stok_gudang;
                        $v->stok_gudang = $sebelum + $c['lolos'];
                        $v->save();
                        StockMutation::create([
                            'product_id' => $it->product_id,
                            'variant_id' => $v->id,
                            'tipe' => 'masuk',
                            'sumber_stok' => 'gudang',
                            'qty' => $c['lolos'],
                            'stok_sebelum' => $sebelum,
                            'stok_sesudah' => $sebelum + $c['lolos'],
                            'keterangan' => 'QC Lolos '.$fresh->no_surat_jalan.($fresh->blind_count ? ' [Blind Count]' : '').' (oleh '.$petugas.')',
                        ]);
                    }
                } elseif ($c['lolos'] > 0) {
                    $prod = Product::lockForUpdate()->find($it->product_id);
                    if ($prod) {
                        $sebelum = (int) $prod->stok_gudang;
                        $prod->stok_gudang = $sebelum + $c['lolos'];
                        $prod->save();
                        StockMutation::create([
                            'product_id' => $prod->id,
                            'tipe' => 'masuk',
                            'sumber_stok' => 'gudang',
                            'qty' => $c['lolos'],
                            'stok_sebelum' => $sebelum,
                            'stok_sesudah' => $sebelum + $c['lolos'],
                            'keterangan' => 'QC Lolos '.$fresh->no_surat_jalan.($fresh->blind_count ? ' [Blind Count]' : '').' (oleh '.$petugas.')',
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

        $pFresh = $penerimaan->fresh(['verifier']);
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

        $petugasNama = $pFresh->verifier->name ?? 'Tim Gudang';
        $isBermasalah = $ringkas['status'] !== 'diverifikasi';

        // Kirim Notifikasi Real-Time Langsung di Aplikasi ke Semua Admin
        AppNotification::kirimKeRole(
            'admin',
            $isBermasalah ? 'qc_bermasalah' : 'qc_sesuai',
            $isBermasalah
                ? '⚠️ QC Bermasalah / Klaim: '.$pFresh->no_surat_jalan
                : '✅ QC Sesuai (Siap Rilis): '.$pFresh->no_surat_jalan,
            "Petugas {$petugasNama} selesai cek fisik • {$ket}.",
            '/admin/penerimaan/'.$pFresh->id,
            $isBermasalah ? 'bahaya' : 'info'
        );

        $level = $isBermasalah ? 'waspada' : 'info';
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

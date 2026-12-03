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
            'tab' => 'nullable|in:semua,acc,menunggu,klaim,sesuai',
        ]);

        $tab = $r->get('tab', 'semua');
        if (! in_array($tab, ['semua', 'acc', 'menunggu', 'klaim', 'sesuai'], true)) {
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
            'acc' => $baseQuery()->where('status', 'menunggu_acc')->count(),
            'menunggu' => $baseQuery()->whereIn('status', ['dicatat', 'hitung_ulang'])->count(),
            'klaim' => $baseQuery()->whereIn('status', ['bermasalah', 'ditolak'])->count(),
            'sesuai' => $baseQuery()->where('status', 'diverifikasi')->count(),
        ];

        $list = $baseQuery()
            ->with(['user', 'assignee', 'verifier', 'approver', 'items'])
            ->withCount('items')
            ->when($tab === 'acc', fn ($x) => $x->where('status', 'menunggu_acc'))
            ->when($tab === 'menunggu', fn ($x) => $x->whereIn('status', ['dicatat', 'hitung_ulang']))
            ->when($tab === 'klaim', fn ($x) => $x->whereIn('status', ['bermasalah', 'ditolak']))
            ->when($tab === 'sesuai', fn ($x) => $x->where('status', 'diverifikasi'))
            ->orderByRaw("CASE WHEN status = 'menunggu_acc' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return web_view('admin-penerimaan', compact('list', 'tab', 'counts', 'q', 'dari', 'sampai'));
    }

    public function create()
    {
        $products = Product::with('variants')->orderBy('nama')->get();
        $staffGudang = User::where('role', 'gudang')->orderBy('name')->get();
        $penerimaan = null;

        return web_view('penerimaan-form', compact('products', 'staffGudang', 'penerimaan'));
    }

    /**
     * Validasi header & baris barang untuk Catat Baru maupun Edit Surat Jalan.
     * Poin 1: Produk lama yang memiliki varian WAJIB dipilih variannya (auto-pilih bila cuma 1 varian).
     */
    protected function validasiDanSiapkanItem(Request $r): array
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
                return ['error' => ['assigned_to' => 'Petugas yang ditugaskan harus memiliki role Gudang.']];
            }
        }

        $bersih = [];
        foreach (array_values($r->items) as $idx => $it) {
            $isBaru = ! empty($it['is_baru']);
            $variantId = ! empty($it['variant_id']) ? (int) $it['variant_id'] : null;

            if ($isBaru) {
                if (empty(trim($it['nama_baru'] ?? ''))) {
                    return ['error' => ['items' => 'Baris '.($idx + 1).': nama barang baru wajib diisi.']];
                }
                $variantId = null;
            } else {
                if (empty($it['product_id'])) {
                    return ['error' => ['items' => 'Baris '.($idx + 1).': pilih barang yang sudah ada ATAU centang "barang baru".']];
                }

                $prodId = (int) $it['product_id'];
                if ($variantId !== null) {
                    $ok = ProductVariant::where('id', $variantId)->where('product_id', $prodId)->exists();
                    if (! $ok) {
                        return ['error' => ['items' => 'Baris '.($idx + 1).': varian tidak cocok dengan barangnya.']];
                    }
                } else {
                    $varianProduk = ProductVariant::where('product_id', $prodId)->pluck('id');
                    if ($varianProduk->count() === 1) {
                        $variantId = (int) $varianProduk->first();
                    } elseif ($varianProduk->count() > 1) {
                        return ['error' => ['items' => 'Baris '.($idx + 1).': wajib memilih varian (ukuran/warna) untuk produk ini.']];
                    }
                }
            }

            $bersih[] = array_merge($it, [
                'variant_id' => $variantId,
                '_is_baru' => $isBaru,
            ]);
        }

        return ['bersih' => $bersih];
    }

    protected function simpanBarisItem(Penerimaan $p, array $bersih, string $noSuratJalan): void
    {
        foreach ($bersih as $it) {
            $productId = $it['product_id'] ?? null;
            $variantId = $it['variant_id'] ?? null;
            if (! empty($it['_is_baru'])) {
                $produk = Product::create([
                    'nama' => trim($it['nama_baru']),
                    'deskripsi' => 'Dibuat dari catat kedatangan '.$noSuratJalan,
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
    }

    public function store(Request $r)
    {
        $hasil = $this->validasiDanSiapkanItem($r);
        if (isset($hasil['error'])) {
            return back()->withErrors($hasil['error'])->withInput();
        }
        $bersih = $hasil['bersih'];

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
            $this->simpanBarisItem($p, $bersih, $r->no_surat_jalan);

            return $p;
        });

        $modeLabel = $p->blind_count ? 'Mode Blind Count' : 'Mode Normal';
        $pesanNotif = "Surat jalan {$p->no_surat_jalan} (".($p->supplier ?: 'Supplier').') • '.count($bersih)." jenis barang ({$modeLabel})."
            .($p->catatan_admin ? " Instruksi: {$p->catatan_admin}" : ' Silakan lakukan pengecekan fisik sekarang.');

        if ($p->assigned_to) {
            AppNotification::kirimKeUser(
                (int) $p->assigned_to,
                'tugas_qc',
                'Tugas Cek Kedatangan Baru: '.$p->no_surat_jalan,
                $pesanNotif,
                '/gudang/penerimaan/'.$p->id,
                'waspada'
            );
        } else {
            AppNotification::kirimKeRole(
                'gudang',
                'tugas_qc',
                'Kedatangan Barang Baru: '.$p->no_surat_jalan,
                $pesanNotif,
                '/gudang/penerimaan/'.$p->id,
                'waspada'
            );
        }

        ActivityLog::catat('terima_catat', $p->no_surat_jalan, count($bersih).' item ('.$modeLabel.', menunggu cek QC gudang)', 'stok', null, '/admin/penerimaan/'.$p->id);

        return redirect('/admin/penerimaan/'.$p->id)->with('ok', 'Kedatangan dicatat & notifikasi langsung dikirim ke Portal Gudang! Stok belum bertambah sampai QC & ACC Admin.');
    }

    public function edit(Penerimaan $penerimaan)
    {
        if ($penerimaan->status !== 'dicatat') {
            return redirect('/admin/penerimaan/'.$penerimaan->id)
                ->withErrors(['edit' => 'Surat jalan yang sudah dicek gudang tidak dapat diedit lagi.']);
        }

        $penerimaan->load(['items.product', 'items.variant']);
        $products = Product::with('variants')->orderBy('nama')->get();
        $staffGudang = User::where('role', 'gudang')->orderBy('name')->get();

        return web_view('penerimaan-form', compact('products', 'staffGudang', 'penerimaan'));
    }

    public function update(Request $r, Penerimaan $penerimaan)
    {
        if ($penerimaan->status !== 'dicatat') {
            return redirect('/admin/penerimaan/'.$penerimaan->id)
                ->withErrors(['edit' => 'Surat jalan yang sudah dicek gudang tidak dapat diedit lagi.']);
        }

        $hasil = $this->validasiDanSiapkanItem($r);
        if (isset($hasil['error'])) {
            return back()->withErrors($hasil['error'])->withInput();
        }
        $bersih = $hasil['bersih'];

        $fotoSjPath = $r->hasFile('foto_surat_jalan')
            ? $r->file('foto_surat_jalan')->store('surat-jalan', 'public')
            : $penerimaan->foto_surat_jalan;
        $blindCount = $r->has('blind_count') ? $r->boolean('blind_count') : false;

        $updated = DB::transaction(function () use ($r, $penerimaan, $bersih, $fotoSjPath, $blindCount) {
            $fresh = Penerimaan::lockForUpdate()->findOrFail($penerimaan->id);
            if ($fresh->status !== 'dicatat') {
                return null;
            }

            $fresh->update([
                'assigned_to' => $r->filled('assigned_to') ? (int) $r->assigned_to : null,
                'no_surat_jalan' => $r->no_surat_jalan,
                'supplier' => $r->supplier,
                'catatan_admin' => $r->catatan_admin ?: null,
                'foto_surat_jalan' => $fotoSjPath,
                'blind_count' => $blindCount,
            ]);

            $fresh->items()->delete();
            $this->simpanBarisItem($fresh, $bersih, $r->no_surat_jalan);

            return $fresh;
        });

        if ($updated === null) {
            return redirect('/admin/penerimaan/'.$penerimaan->id)
                ->withErrors(['edit' => 'Surat jalan sudah diproses gudang dan tidak dapat diedit lagi.']);
        }

        $modeLabel = $updated->blind_count ? 'Mode Blind Count' : 'Mode Normal';
        $pesanNotif = "Admin memperbarui daftar surat jalan {$updated->no_surat_jalan} (".($updated->supplier ?: 'Supplier').') • '.count($bersih)." jenis barang ({$modeLabel})."
            .($updated->catatan_admin ? " Instruksi: {$updated->catatan_admin}" : ' Silakan periksa daftar terbaru sebelum cek fisik.');

        if ($updated->assigned_to) {
            AppNotification::kirimKeUser(
                (int) $updated->assigned_to,
                'tugas_qc',
                'Perubahan Tugas QC: '.$updated->no_surat_jalan,
                $pesanNotif,
                '/gudang/penerimaan/'.$updated->id,
                'waspada'
            );
        } else {
            AppNotification::kirimKeRole(
                'gudang',
                'tugas_qc',
                'Perubahan Kedatangan Barang: '.$updated->no_surat_jalan,
                $pesanNotif,
                '/gudang/penerimaan/'.$updated->id,
                'waspada'
            );
        }

        ActivityLog::catat('terima_edit', $updated->no_surat_jalan, count($bersih).' item ('.$modeLabel.', surat jalan diperbarui sebelum QC)', 'stok', null, '/admin/penerimaan/'.$updated->id);

        return redirect('/admin/penerimaan/'.$updated->id)->with('ok', 'Catatan kedatangan diperbarui & notifikasi pembaruan dikirim ke Portal Gudang.');
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load(['items.product', 'items.variant', 'user', 'assignee', 'verifier', 'approver']);

        return web_view('penerimaan-verifikasi', compact('penerimaan'));
    }

    public function verify(Request $r, Penerimaan $penerimaan)
    {
        // Form QC Darurat oleh Admin langsung menyetujui (auto-ACC) ke Stok Gudang Ready
        return self::prosesVerifikasiQC($r, $penerimaan, '/admin/penerimaan/'.$penerimaan->id, true);
    }

    /**
     * Mesin QC Bersama (dipanggil dari Portal Gudang maupun Form Darurat Admin).
     * Solusi B:
     * - Dari Portal Gudang ($autoAcc = false): hasil QC disimpan -> status `menunggu_acc` (STOK BELUM MASUK),
     *   lalu Admin wajib memeriksa & klik ACC atau Minta Hitung Ulang.
     * - Dari Form QC Darurat Admin ($autoAcc = true): langsung masuk Stok Gudang Ready (auto-ACC).
     */
    public static function prosesVerifikasiQC(Request $r, Penerimaan $penerimaan, string $redirectUrl, bool $autoAcc = false)
    {
        abort_unless($penerimaan->bolehDiaksesGudang(Auth::user()), 403, 'Surat jalan ini ditugaskan ke petugas gudang lain.');

        if (! $penerimaan->bisaDicekGudang()) {
            return redirect($redirectUrl)->withErrors(['hasil' => 'Surat jalan ini sudah dicek dan tidak dalam status antre cek gudang.']);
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

            // Wajib unggah foto bukti bila ada barang Rusak / Salah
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

        $ringkas = DB::transaction(function () use ($penerimaan, $items, $files, $computed, $autoAcc) {
            $fresh = Penerimaan::lockForUpdate()->findOrFail($penerimaan->id);
            if (! $fresh->bisaDicekGudang()) {
                return null;
            }

            $totalLolos = 0;
            $totalRusak = 0;
            $totalKurang = 0;
            $totalSalah = 0;
            $totalLebih = 0;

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
            }

            $fresh->update([
                'status' => 'menunggu_acc',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'catatan_acc' => null,
            ]);

            if ($autoAcc) {
                return self::terapkanAccKeStok($fresh, 'QC langsung & disetujui oleh Admin');
            }

            return [
                'mode' => 'menunggu_acc',
                'lolos' => $totalLolos,
                'rusak' => $totalRusak,
                'kurang' => $totalKurang,
                'salah' => $totalSalah,
                'lebih' => $totalLebih,
            ];
        });

        if ($ringkas === null) {
            return redirect($redirectUrl)->with('ok', 'Surat jalan ini sudah diproses sebelumnya.');
        }

        $pFresh = $penerimaan->fresh(['verifier', 'approver']);
        $petugasNama = $pFresh->verifier->name ?? 'Tim Gudang';
        $adaTemuan = ($ringkas['rusak'] + $ringkas['kurang'] + $ringkas['salah'] + $ringkas['lebih']) > 0;

        $ket = "Bagus {$ringkas['lolos']} pcs";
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

        if ($ringkas['mode'] === 'menunggu_acc') {
            AppNotification::kirimKeRole(
                'admin',
                'qc_menunggu_acc',
                ($adaTemuan ? 'Menunggu ACC Admin (Ada Selisih): ' : 'Menunggu ACC Admin (Cocok): ').$pFresh->no_surat_jalan,
                "Petugas {$petugasNama} selesai cek fisik • {$ket}. Buka detail untuk ACC ke Stok Gudang atau minta hitung ulang.",
                '/admin/penerimaan/'.$pFresh->id,
                $adaTemuan ? 'bahaya' : 'waspada'
            );

            ActivityLog::catat('terima_qc_lapor', $pFresh->no_surat_jalan, "Menunggu ACC Admin ({$ket})", 'stok', $adaTemuan ? 'waspada' : 'info', '/admin/penerimaan/'.$pFresh->id);

            return redirect($redirectUrl)->with('ok', 'Laporan pengecekan fisik terkirim ke Admin! Stok akan masuk ke Stok Gudang Ready setelah di-ACC oleh Admin.');
        }

        // Auto-ACC path (Admin Emergency QC)
        WaNotifier::penerimaanHasilQC($pFresh);
        $isBermasalah = $ringkas['status'] !== 'diverifikasi';
        ActivityLog::catat('terima_verifikasi', $pFresh->no_surat_jalan, $ket, 'stok', $isBermasalah ? 'waspada' : 'info', '/admin/penerimaan/'.$pFresh->id);

        $pesan = match ($ringkas['status']) {
            'diverifikasi' => "QC Disetujui: {$ringkas['lolos']} pcs resmi masuk ke Stok Gudang Ready (menunggu Admin rilis ke katalog).",
            'bermasalah' => "QC Disetujui Sebagian: {$ringkas['lolos']} pcs masuk Stok Gudang Ready; selisih/rusak tercatat untuk tindak lanjut Admin.",
            default => 'QC Ditolak Semua: 0 pcs masuk stok.',
        };

        return redirect($redirectUrl)->with('ok', $pesan);
    }

    /**
     * Helper internal dalam transaksi: menerapkan ACC Admin & memasukkan qty_lolos ke kantong Stok Gudang Ready.
     */
    protected static function terapkanAccKeStok(Penerimaan $fresh, ?string $catatanAcc = null): array
    {
        $items = $fresh->items()->get();
        $petugasQc = $fresh->verifier->name ?? 'Gudang';
        $adminName = Auth::user()->name ?? 'Admin';

        $totalLolos = 0;
        $totalRusak = 0;
        $totalKurang = 0;
        $totalSalah = 0;
        $totalLebih = 0;

        foreach ($items as $it) {
            $lolos = (int) $it->qty_lolos;
            $totalLolos += $lolos;
            $totalRusak += (int) $it->qty_rusak;
            $totalKurang += (int) $it->qty_kurang;
            $totalSalah += (int) $it->qty_salah;
            $totalLebih += (int) $it->qty_lebih;

            if ($lolos > 0 && $it->variant_id) {
                $v = ProductVariant::lockForUpdate()->find($it->variant_id);
                if ($v) {
                    $sebelum = (int) $v->stok_gudang;
                    $v->stok_gudang = $sebelum + $lolos;
                    $v->save();
                    StockMutation::create([
                        'product_id' => $it->product_id,
                        'variant_id' => $v->id,
                        'tipe' => 'masuk',
                        'sumber_stok' => 'gudang',
                        'qty' => $lolos,
                        'stok_sebelum' => $sebelum,
                        'stok_sesudah' => $sebelum + $lolos,
                        'keterangan' => 'ACC Admin '.$fresh->no_surat_jalan.' (QC: '.$petugasQc.', ACC: '.$adminName.')',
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
                        'keterangan' => 'ACC Admin '.$fresh->no_surat_jalan.' (QC: '.$petugasQc.', ACC: '.$adminName.')',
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
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'catatan_acc' => $catatanAcc,
            'status_klaim' => $statusKlaim,
        ]);

        return [
            'mode' => 'acc',
            'status' => $statusBaru,
            'lolos' => $totalLolos,
            'rusak' => $totalRusak,
            'kurang' => $totalKurang,
            'salah' => $totalSalah,
            'lebih' => $totalLebih,
        ];
    }

    /**
     * Tahap 3A (Solusi B): Admin ACC laporan QC Gudang -> barang lolos resmi masuk Stok Gudang Ready.
     */
    public function accAdmin(Request $r, Penerimaan $penerimaan)
    {
        $r->validate([
            'catatan_acc' => 'nullable|string|max:500',
        ]);

        $ringkas = DB::transaction(function () use ($r, $penerimaan) {
            $fresh = Penerimaan::with('verifier')->lockForUpdate()->findOrFail($penerimaan->id);
            if ($fresh->status !== 'menunggu_acc') {
                return null;
            }

            return self::terapkanAccKeStok($fresh, $r->catatan_acc ?: null);
        });

        if ($ringkas === null) {
            return back()->withErrors(['acc' => 'Surat jalan ini tidak sedang dalam status Menunggu ACC Admin.']);
        }

        $pFresh = $penerimaan->fresh(['verifier', 'approver']);
        WaNotifier::penerimaanHasilQC($pFresh);

        if ($pFresh->verified_by && (int) $pFresh->verified_by !== (int) Auth::id()) {
            AppNotification::kirimKeUser(
                (int) $pFresh->verified_by,
                'qc_disetujui',
                'QC Disetujui Admin: '.$pFresh->no_surat_jalan,
                "Admin menyetujui laporan QC Anda. {$ringkas['lolos']} pcs resmi masuk ke Stok Gudang Ready."
                    .($pFresh->catatan_acc ? " Catatan Admin: {$pFresh->catatan_acc}" : ''),
                '/gudang/penerimaan/'.$pFresh->id,
                'info'
            );
        }

        ActivityLog::catat('terima_acc', $pFresh->no_surat_jalan, "ACC Admin: {$ringkas['lolos']} pcs masuk Stok Gudang Ready (status: {$ringkas['status']})", 'stok', $ringkas['status'] === 'diverifikasi' ? 'info' : 'waspada', '/admin/penerimaan/'.$pFresh->id);

        return redirect('/admin/penerimaan/'.$pFresh->id)->with('ok', "ACC berhasil! {$ringkas['lolos']} pcs resmi masuk ke Stok Gudang Ready. Anda sekarang bisa merilisnya ke katalog pembeli.");
    }

    /**
     * Tahap 3B (Solusi B): Admin menolak laporan QC & meminta Staff Gudang melakukan hitung ulang fisik.
     */
    public function mintaHitungUlang(Request $r, Penerimaan $penerimaan)
    {
        $r->validate([
            'catatan_acc' => 'required|string|min:5|max:500',
        ]);

        $ok = DB::transaction(function () use ($r, $penerimaan) {
            $fresh = Penerimaan::lockForUpdate()->findOrFail($penerimaan->id);
            if ($fresh->status !== 'menunggu_acc') {
                return false;
            }

            $fresh->update([
                'status' => 'hitung_ulang',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'catatan_acc' => trim($r->catatan_acc),
            ]);

            return true;
        });

        if (! $ok) {
            return back()->withErrors(['acc' => 'Surat jalan ini tidak sedang dalam status Menunggu ACC Admin.']);
        }

        $pFresh = $penerimaan->fresh();
        $targetUserId = $pFresh->verified_by ?: $pFresh->assigned_to;
        if ($targetUserId) {
            $targetUser = User::find($targetUserId);
            if ($targetUser && $targetUser->role === 'gudang') {
                AppNotification::kirimKeUser(
                    (int) $targetUserId,
                    'qc_hitung_ulang',
                    'Perlu Hitung Ulang QC: '.$pFresh->no_surat_jalan,
                    'Admin meminta pengecekan ulang: '.$pFresh->catatan_acc,
                    '/gudang/penerimaan/'.$pFresh->id,
                    'bahaya'
                );
            } else {
                AppNotification::kirimKeRole(
                    'gudang',
                    'qc_hitung_ulang',
                    'Perlu Hitung Ulang QC: '.$pFresh->no_surat_jalan,
                    'Admin meminta pengecekan ulang: '.$pFresh->catatan_acc,
                    '/gudang/penerimaan/'.$pFresh->id,
                    'bahaya'
                );
            }
        } else {
            AppNotification::kirimKeRole(
                'gudang',
                'qc_hitung_ulang',
                'Perlu Hitung Ulang QC: '.$pFresh->no_surat_jalan,
                'Admin meminta pengecekan ulang: '.$pFresh->catatan_acc,
                '/gudang/penerimaan/'.$pFresh->id,
                'bahaya'
            );
        }

        ActivityLog::catat('terima_hitung_ulang', $pFresh->no_surat_jalan, 'Diminta hitung ulang: '.$pFresh->catatan_acc, 'stok', 'waspada', '/admin/penerimaan/'.$pFresh->id);

        return redirect('/admin/penerimaan/'.$pFresh->id)->with('ok', 'Permintaan hitung ulang dikirim ke Staff Gudang! Stok belum berubah.');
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

        ActivityLog::catat('klaim_supplier', $penerimaan->no_surat_jalan, 'Status tindak lanjut → '.$r->status_klaim, 'stok', null, '/admin/penerimaan/'.$penerimaan->id);

        return back()->with('ok', 'Catatan tindak lanjut selisih diperbarui.');
    }

    public function destroy(Penerimaan $penerimaan)
    {
        abort_unless($penerimaan->bisaDicekGudang(), 400);
        $penerimaan->items()->delete();
        $penerimaan->delete();

        return redirect('/admin/penerimaan')->with('ok', 'Catatan kedatangan dibatalkan (stok tak berubah).');
    }
}

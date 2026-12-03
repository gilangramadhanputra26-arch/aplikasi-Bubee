<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\OpnameSesi;
use App\Models\Penerimaan;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GudangPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $gudang;

    private User $gudangB;

    private User $enduser;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status_reseller' => 'none',
            'email_verified_at' => now(),
        ]);

        $this->gudang = User::create([
            'name' => 'Staff Gudang A',
            'email' => 'gudang@test.local',
            'password' => Hash::make('password'),
            'role' => 'gudang',
            'status_reseller' => 'none',
            'email_verified_at' => now(),
        ]);

        $this->gudangB = User::create([
            'name' => 'Staff Gudang B',
            'email' => 'gudang2@test.local',
            'password' => Hash::make('password'),
            'role' => 'gudang',
            'status_reseller' => 'none',
            'email_verified_at' => now(),
        ]);

        $this->enduser = User::create([
            'name' => 'Pembeli Test',
            'email' => 'buyer@test.local',
            'password' => Hash::make('password'),
            'role' => 'enduser',
            'status_reseller' => 'none',
            'email_verified_at' => now(),
        ]);
    }

    private function fakePhoto(string $name = 'bukti.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_role_guard_separation_of_duties(): void
    {
        foreach (['/admin', '/admin/laporan', '/admin/verifikasi', '/admin/penerimaan/baru', '/admin/users', '/admin/pengaturan'] as $url) {
            $this->actingAs($this->gudang)->get($url)->assertRedirect('/gudang');
        }

        $this->actingAs($this->enduser)->get('/gudang')->assertRedirect('/');

        foreach (['web', 'hp'] as $mode) {
            foreach (['/gudang', '/gudang/penerimaan', '/gudang/stok', '/gudang/opname', '/gudang/stok-keluar', '/gudang/mutasi'] as $url) {
                $this->actingAs($this->gudang)->withSession(['tampilan' => $mode])->get($url)->assertOk();
            }
        }
    }

    public function test_blind_count_pic_guard_inapp_notification_and_anti_inflation(): void
    {
        $product = Product::create([
            'nama' => 'Tumbler Blind Count',
            'deskripsi' => 'Uji Blind',
            'kategori' => 'Tumbler',
            'berat_gram' => 250,
            'stok' => 5,
            'stok_gudang' => 0,
            'harga_enduser' => 110000,
            'harga_reseller' => 80000,
            'min_reseller' => 6,
            'is_active' => true,
        ]);
        $variant = $product->variants()->create([
            'ukuran' => '500ml',
            'warna' => 'Putih',
            'stok' => 5,
            'stok_gudang' => 0,
            'sku' => 'TEST-BLD-1',
        ]);

        // Admin assigns strictly to Staff Gudang A with Blind Count ON + instructions + photo SJ
        $this->actingAs($this->admin)->post('/admin/penerimaan', [
            'no_surat_jalan' => 'SJ-BLIND-777',
            'supplier' => 'PT Rahasia Jaya',
            'assigned_to' => $this->gudang->id,
            'catatan_admin' => 'Cek tutup botol dengan teliti',
            'foto_surat_jalan' => $this->fakePhoto('sj.png'),
            'blind_count' => 1,
            'items' => [
                ['product_id' => $product->id, 'variant_id' => $variant->id, 'qty_klaim' => 77],
            ],
        ])->assertRedirect();

        $p = Penerimaan::with('items')->where('no_surat_jalan', 'SJ-BLIND-777')->firstOrFail();
        $item = $p->items->first();

        $this->assertTrue($p->blind_count);
        $this->assertSame($this->gudang->id, $p->assigned_to);
        $this->assertNotNull($p->foto_surat_jalan);

        // Staff Gudang A receives real-time in-app notification WITHOUT qty leak; Staff Gudang B does NOT!
        $notifA = AppNotification::where('user_id', $this->gudang->id)->where('tipe', 'tugas_qc')->first();
        $this->assertNotNull($notifA);
        $this->assertStringNotContainsString('77 pcs', $notifA->pesan);
        $this->assertSame(0, AppNotification::where('user_id', $this->gudangB->id)->count());

        // Polling JSON endpoint works for Staff Gudang A
        $this->actingAs($this->gudang)->getJson('/notif/poll')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // Mark notification read works & redirects to /gudang/penerimaan/{id}
        $this->actingAs($this->gudang)->post('/notif/'.$notifA->id.'/baca')
            ->assertRedirect('/gudang/penerimaan/'.$p->id);
        $this->assertNotNull($notifA->fresh()->read_at);

        // Staff Gudang B is strictly BLOCKED (403) from viewing or verifying Staff A's assigned task
        $this->actingAs($this->gudangB)->get('/gudang/penerimaan/'.$p->id)->assertForbidden();
        $this->actingAs($this->gudangB)->post('/gudang/penerimaan/'.$p->id.'/verifikasi', [
            'hasil' => [$item->id => ['lolos' => 77, 'rusak' => 0, 'salah' => 0]],
        ])->assertForbidden();

        // HTML Leak Check: Blind Count page for Staff A must NOT contain the claim number "77" or "Set Semua 100% Sesuai"
        foreach (['web', 'hp'] as $mode) {
            $resp = $this->actingAs($this->gudang)->withSession(['tampilan' => $mode])->get('/gudang/penerimaan/'.$p->id)->assertOk();
            $resp->assertSee('Cek tutup botol dengan teliti');
            $resp->assertDontSee('Set Semua 100% Sesuai');
            $resp->assertDontSee('data-klaim="77"', false);
            $resp->assertDontSee('77 <span', false);
        }

        // Case 1: Shortage + Defect WITHOUT photo MUST be rejected!
        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$p->id.'/verifikasi', [
            'hasil' => [$item->id => ['lolos' => 70, 'rusak' => 2, 'salah' => 0]],
        ])->assertSessionHasErrors('foto_bukti');
        $this->assertSame('dicatat', $p->fresh()->status);

        // Case 2: Shortage + Defect WITH photo -> server auto-calculates Kurang = 77 - (70+2) = 5, enters MENUNGGU ACC ADMIN (stock STILL 0!)
        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$p->id.'/verifikasi', [
            'hasil' => [$item->id => ['lolos' => 70, 'rusak' => 2, 'salah' => 0, 'catatan' => '2 penyok']],
            'foto_bukti' => [$item->id => $this->fakePhoto('rusak.png')],
        ])->assertRedirect('/gudang/penerimaan/'.$p->id);

        $p->refresh();
        $item->refresh();
        $variant->refresh();

        $this->assertSame('menunggu_acc', $p->status);
        $this->assertSame(70, (int) $item->qty_lolos);
        $this->assertSame(2, (int) $item->qty_rusak);
        $this->assertSame(5, (int) $item->qty_kurang);
        $this->assertSame(0, (int) $item->qty_lebih);
        $this->assertNotNull($item->foto_bukti);
        $this->assertSame(0, (int) $variant->stok_gudang); // NOT added before Admin ACC!
        $this->assertSame(5, (int) $variant->stok); // catalog untouched!

        // Admin received real-time in-app bahaya alert waiting for ACC
        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('tipe', 'qc_menunggu_acc')->where('level', 'bahaya')->exists());

        // Portal Gudang renders MENUNGGU ACC ADMIN cleanly on Web & HP and NEVER shows "Menunggu Respon Supplier"
        foreach (['web', 'hp'] as $mode) {
            $this->actingAs($this->gudang)->withSession(['tampilan' => $mode])
                ->get('/gudang/penerimaan?tab=menunggu_acc')
                ->assertOk()
                ->assertSee('MENUNGGU ACC ADMIN')
                ->assertDontSee('Menunggu Respon Supplier');
            $this->actingAs($this->gudang)->withSession(['tampilan' => $mode])
                ->get('/gudang/penerimaan/'.$p->id)
                ->assertOk()
                ->assertSee('Menunggu ACC Admin')
                ->assertDontSee('Menunggu Respon Supplier');
            $this->actingAs($this->admin)->withSession(['tampilan' => $mode])
                ->get('/admin/penerimaan/'.$p->id)
                ->assertOk()
                ->assertSee('Minta Staff Gudang Hitung Ulang');
        }

        // Staff Gudang cannot call Admin ACC or Recount endpoints
        $this->actingAs($this->gudang)->post('/admin/penerimaan/'.$p->id.'/acc')->assertRedirect('/gudang');
        $this->actingAs($this->gudang)->post('/admin/penerimaan/'.$p->id.'/hitung-ulang', ['catatan_acc' => 'coba curang'])->assertRedirect('/gudang');

        // Case 2B: Admin requests RECOUNT (short reason rejected, valid reason succeeds & notifies Staff A)
        $this->actingAs($this->admin)->post('/admin/penerimaan/'.$p->id.'/hitung-ulang', [
            'catatan_acc' => 'cek',
        ])->assertSessionHasErrors('catatan_acc');

        $this->actingAs($this->admin)->post('/admin/penerimaan/'.$p->id.'/hitung-ulang', [
            'catatan_acc' => 'Tolong cek ulang dus belakang, selisih 5 pcs terlalu besar',
        ])->assertRedirect('/admin/penerimaan/'.$p->id);

        $p->refresh();
        $variant->refresh();
        $this->assertSame('hitung_ulang', $p->status);
        $this->assertSame(0, (int) $variant->stok_gudang);
        $this->assertTrue(AppNotification::where('user_id', $this->gudang->id)->where('tipe', 'qc_hitung_ulang')->where('level', 'bahaya')->exists());

        // Staff Gudang A sees Admin's recount note & existing foto_bukti indicator, then re-submits QC
        $this->actingAs($this->gudang)->withSession(['tampilan' => 'web'])
            ->get('/gudang/penerimaan/'.$p->id)
            ->assertOk()
            ->assertSee('Tolong cek ulang dus belakang')
            ->assertSee('Foto bukti sebelumnya tersimpan');

        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$p->id.'/verifikasi', [
            'hasil' => [$item->id => ['lolos' => 70, 'rusak' => 2, 'salah' => 0, 'catatan' => 'Sudah hitung ulang, tetap 2 penyok & 5 kurang']],
        ])->assertRedirect('/gudang/penerimaan/'.$p->id);
        $this->assertSame('menunggu_acc', $p->fresh()->status);
        $this->assertSame(0, (int) $variant->fresh()->stok_gudang);

        // Case 2C: Admin ACCs -> stock atomically enters stok_gudang, Staff Gudang notified, double-ACC blocked!
        $this->actingAs($this->admin)->post('/admin/penerimaan/'.$p->id.'/acc', [
            'catatan_acc' => 'Disetujui setelah hitung ulang',
        ])->assertRedirect('/admin/penerimaan/'.$p->id);

        $p->refresh();
        $variant->refresh();
        $this->assertSame('bermasalah', $p->status);
        $this->assertSame($this->admin->id, $p->approved_by);
        $this->assertNotNull($p->approved_at);
        $this->assertSame('Disetujui setelah hitung ulang', $p->catatan_acc);
        $this->assertSame(70, (int) $variant->stok_gudang);
        $this->assertSame(5, (int) $variant->stok);
        $this->assertTrue(AppNotification::where('user_id', $this->gudang->id)->where('tipe', 'qc_disetujui')->exists());

        // Double-ACC protection: calling ACC again MUST NOT double stock!
        $this->actingAs($this->admin)->post('/admin/penerimaan/'.$p->id.'/acc')->assertSessionHasErrors('acc');
        $this->assertSame(70, (int) $variant->fresh()->stok_gudang);

        // Portal Gudang after ACC still NEVER shows "Menunggu Respon Supplier"
        $this->actingAs($this->gudang)->withSession(['tampilan' => 'web'])
            ->get('/gudang/penerimaan?tab=selesai')
            ->assertOk()
            ->assertSee('DISETUJUI (ADA SELISIH)')
            ->assertDontSee('Menunggu Respon Supplier');

        // Case 3: Anti-inflation overage test (klaim 10, staff enters 15 bagus -> capped at 10, lebih = 5, stock enters only after Admin ACC!)
        $this->actingAs($this->admin)->post('/admin/penerimaan', [
            'no_surat_jalan' => 'SJ-BLIND-OVER',
            'supplier' => 'PT Over',
            'blind_count' => 1,
            'items' => [['product_id' => $product->id, 'variant_id' => $variant->id, 'qty_klaim' => 10]],
        ])->assertRedirect();
        $pOver = Penerimaan::with('items')->where('no_surat_jalan', 'SJ-BLIND-OVER')->firstOrFail();
        $itOver = $pOver->items->first();

        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$pOver->id.'/verifikasi', [
            'hasil' => [$itOver->id => ['lolos' => 15, 'rusak' => 0, 'salah' => 0]],
        ])->assertRedirect('/gudang/penerimaan/'.$pOver->id);

        $itOver->refresh();
        $variant->refresh();
        $this->assertSame(10, (int) $itOver->qty_lolos);
        $this->assertSame(5, (int) $itOver->qty_lebih);
        $this->assertSame('menunggu_acc', $pOver->fresh()->status);
        $this->assertSame(70, (int) $variant->stok_gudang); // Still 70 before Admin ACC

        $this->actingAs($this->admin)->post('/admin/penerimaan/'.$pOver->id.'/acc')->assertRedirect('/admin/penerimaan/'.$pOver->id);
        $variant->refresh();
        $this->assertSame('bermasalah', $pOver->fresh()->status);
        $this->assertSame(80, (int) $variant->stok_gudang); // 70 + 10 (NOT 85!)
    }

    public function test_date_range_and_search_filter_on_admin_and_gudang_penerimaan(): void
    {
        $product = Product::create([
            'nama' => 'Tumbler Khusus Cari',
            'deskripsi' => 'Uji',
            'kategori' => 'Tumbler',
            'berat_gram' => 200,
            'stok' => 0,
            'stok_gudang' => 0,
            'harga_enduser' => 90000,
            'harga_reseller' => 65000,
            'min_reseller' => 6,
            'is_active' => false,
        ]);
        $variant = $product->variants()->create(['ukuran' => 'M', 'warna' => 'Biru', 'stok' => 0, 'stok_gudang' => 0, 'sku' => 'CARI-1']);

        $pOld = Penerimaan::create(['user_id' => $this->admin->id, 'no_surat_jalan' => 'SJ-LAMA-01', 'supplier' => 'PT Lama', 'status' => 'dicatat', 'blind_count' => true]);
        $pOld->items()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'qty_klaim' => 10]);
        DB::table('penerimaan')->where('id', $pOld->id)->update(['created_at' => '2026-10-01 09:00:00']);

        $pNew = Penerimaan::create(['user_id' => $this->admin->id, 'no_surat_jalan' => 'SJ-BARU-02', 'supplier' => 'PT Baru', 'status' => 'dicatat', 'blind_count' => true]);
        $pNew->items()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'qty_klaim' => 15]);
        DB::table('penerimaan')->where('id', $pNew->id)->update(['created_at' => '2026-12-02 15:30:00']);

        // Filter by date on Admin
        $this->actingAs($this->admin)->withSession(['tampilan' => 'web'])
            ->get('/admin/penerimaan?dari=2026-12-01&sampai=2026-12-02')
            ->assertOk()
            ->assertSee('SJ-BARU-02')
            ->assertDontSee('SJ-LAMA-01');

        // Filter by date & search on Gudang
        $this->actingAs($this->gudang)->withSession(['tampilan' => 'web'])
            ->get('/gudang/penerimaan?tab=semua&dari=2026-10-01&sampai=2026-10-01')
            ->assertOk()
            ->assertSee('SJ-LAMA-01')
            ->assertDontSee('SJ-BARU-02');

        // Search by product name
        $this->actingAs($this->admin)->withSession(['tampilan' => 'web'])
            ->get('/admin/penerimaan?q=Tumbler+Khusus+Cari')
            ->assertOk()
            ->assertSee('SJ-BARU-02')
            ->assertSee('SJ-LAMA-01');
    }

    public function test_two_bucket_qc_release_and_pull_flow(): void
    {
        $this->actingAs($this->admin)->post('/admin/penerimaan', [
            'no_surat_jalan' => 'SJ-TEST-001',
            'supplier' => 'PT Tumbler Jaya',
            'blind_count' => 1,
            'items' => [
                [
                    'is_baru' => 1,
                    'nama_baru' => 'Tumbler Baru Draft',
                    'harga_enduser' => 100000,
                    'harga_reseller' => 75000,
                    'qty_klaim' => 20,
                ],
            ],
        ])->assertRedirect();

        $penerimaan = Penerimaan::with('items')->where('no_surat_jalan', 'SJ-TEST-001')->firstOrFail();
        $item = $penerimaan->items->first();
        $product = Product::findOrFail($item->product_id);
        $variant = ProductVariant::findOrFail($item->variant_id);

        $this->assertFalse((bool) $product->is_active);
        $this->assertSame(0, (int) $product->stok);
        $this->assertSame(0, (int) $product->stok_gudang);

        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$penerimaan->id.'/verifikasi', [
            'hasil' => [
                $item->id => ['lolos' => 20, 'rusak' => 0, 'salah' => 0, 'catatan' => 'Sesuai semua'],
            ],
        ])->assertRedirect('/gudang/penerimaan/'.$penerimaan->id);

        $penerimaan->refresh();
        $product->refresh();
        $variant->refresh();

        $this->assertSame('menunggu_acc', $penerimaan->status);
        $this->assertSame(0, (int) $variant->stok_gudang);
        $this->assertSame(0, (int) $variant->stok);
        $this->assertFalse((bool) $product->is_active);

        // Admin ACCs -> 20 pcs enters Stok Gudang Ready, still unpublished until Admin releases
        $this->actingAs($this->admin)->post('/admin/penerimaan/'.$penerimaan->id.'/acc')->assertRedirect('/admin/penerimaan/'.$penerimaan->id);

        $penerimaan->refresh();
        $product->refresh();
        $variant->refresh();

        $this->assertSame('diverifikasi', $penerimaan->status);
        $this->assertSame(20, (int) $variant->stok_gudang);
        $this->assertSame(0, (int) $variant->stok);
        $this->assertFalse((bool) $product->is_active);

        $this->actingAs($this->admin)->post('/admin/varian/'.$variant->id.'/rilis', ['qty' => 8, 'aktifkan' => 1])->assertRedirect();
        $product->refresh();
        $variant->refresh();
        $this->assertSame(12, (int) $variant->stok_gudang);
        $this->assertSame(8, (int) $variant->stok);
        $this->assertTrue((bool) $product->is_active);

        $this->actingAs($this->admin)->post('/admin/varian/'.$variant->id.'/tarik', ['qty' => 3])->assertRedirect();
        $variant->refresh();
        $this->assertSame(15, (int) $variant->stok_gudang);
        $this->assertSame(5, (int) $variant->stok);

        $this->actingAs($this->admin)->post('/admin/produk/'.$product->id.'/rilis-semua')->assertRedirect();
        $variant->refresh();
        $this->assertSame(0, (int) $variant->stok_gudang);
        $this->assertSame(20, (int) $variant->stok);
    }

    public function test_warehouse_opname_and_manual_stock_out_anticheat_controls(): void
    {
        $product = Product::create([
            'nama' => 'Tumbler Opname Gudang',
            'deskripsi' => 'Uji',
            'kategori' => 'Tumbler',
            'berat_gram' => 250,
            'stok' => 15,
            'stok_gudang' => 42,
            'harga_enduser' => 90000,
            'harga_reseller' => 65000,
            'min_reseller' => 6,
            'is_active' => true,
        ]);
        $variant = $product->variants()->create([
            'ukuran' => '750ml',
            'warna' => 'Navy',
            'stok' => 15,
            'stok_gudang' => 42,
            'sku' => 'TEST-OPG-1',
        ]);

        // Anti-fraud #4a: Manual stock out 'rusak' WITHOUT photo MUST fail!
        $this->actingAs($this->gudang)->post('/gudang/stok-keluar', [
            'variant_id' => $variant->id,
            'qty' => 2,
            'alasan' => 'rusak',
            'catatan' => 'Jatuh',
        ])->assertSessionHasErrors('foto_bukti');

        // Anti-fraud #4b: Manual stock out 'hilang' with short note (<10 chars) MUST fail!
        $this->actingAs($this->gudang)->post('/gudang/stok-keluar', [
            'variant_id' => $variant->id,
            'qty' => 1,
            'alasan' => 'hilang',
            'catatan' => 'hilang',
        ])->assertSessionHasErrors('catatan');

        // Valid manual stock out WITH photo -> succeeds, saves foto_bukti & alerts Admin!
        $this->actingAs($this->gudang)->post('/gudang/stok-keluar', [
            'variant_id' => $variant->id,
            'qty' => 2,
            'alasan' => 'rusak',
            'catatan' => 'Jatuh di rak B2',
            'foto_bukti' => $this->fakePhoto('pecah.png'),
        ])->assertRedirect('/gudang/mutasi');

        $variant->refresh();
        $this->assertSame(40, (int) $variant->stok_gudang);
        $this->assertSame(15, (int) $variant->stok);
        $mut = StockMutation::where('variant_id', $variant->id)->where('sumber_stok', 'gudang')->where('tipe', 'keluar')->latest()->first();
        $this->assertNotNull($mut?->foto_bukti);
        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('tipe', 'stok_keluar_gudang')->exists());

        // Opname Gudang discrepancy alerts Admin & isolates catalog
        $this->actingAs($this->gudang)->post('/gudang/opname/mulai', ['cakupan' => 'ready_gudang'])->assertRedirect();
        $sesi = OpnameSesi::where('sumber_stok', 'gudang')->where('status', 'jalan')->firstOrFail();

        $this->actingAs($this->admin)->get('/admin/opname/'.$sesi->id)->assertNotFound();

        $this->actingAs($this->gudang)->post('/gudang/opname/'.$sesi->id.'/hitung', [
            'fisik' => [$variant->id => 39],
            'next' => 1,
        ])->assertRedirect('/gudang/opname/'.$sesi->id.'/review');

        $this->actingAs($this->gudang)->post('/gudang/opname/'.$sesi->id.'/sahkan')->assertRedirect('/gudang/opname');

        $variant->refresh();
        $this->assertSame(39, (int) $variant->stok_gudang);
        $this->assertSame(15, (int) $variant->stok);
        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('tipe', 'opname_selisih')->where('level', 'bahaya')->exists());

        // Admin mark all read works
        $this->actingAs($this->admin)->postJson('/notif/baca-semua')->assertOk();
        $this->assertSame(0, AppNotification::where('user_id', $this->admin->id)->whereNull('read_at')->count());
    }

    public function test_mandatory_variant_selection_and_edit_penerimaan_rules(): void
    {
        // Product A has 2 variants (multi-variant -> MUST choose variant_id)
        $prodMulti = Product::create([
            'nama' => 'Tumbler Multi Varian',
            'deskripsi' => 'Uji Varian',
            'kategori' => 'Tumbler',
            'berat_gram' => 250,
            'stok' => 0,
            'stok_gudang' => 0,
            'harga_enduser' => 120000,
            'harga_reseller' => 90000,
            'min_reseller' => 6,
            'is_active' => true,
        ]);
        $varPink = $prodMulti->variants()->create(['ukuran' => '500ml', 'warna' => 'Pink', 'stok' => 0, 'stok_gudang' => 0, 'sku' => 'MV-PINK']);
        $varHitam = $prodMulti->variants()->create(['ukuran' => '500ml', 'warna' => 'Hitam', 'stok' => 0, 'stok_gudang' => 0, 'sku' => 'MV-HITAM']);

        // Product B has 1 variant (single-variant -> auto-assigned if variant_id omitted)
        $prodSingle = Product::create([
            'nama' => 'Tumbler Single Varian',
            'deskripsi' => 'Uji Tunggal',
            'kategori' => 'Tumbler',
            'berat_gram' => 250,
            'stok' => 0,
            'stok_gudang' => 0,
            'harga_enduser' => 100000,
            'harga_reseller' => 75000,
            'min_reseller' => 6,
            'is_active' => true,
        ]);
        $varOnly = $prodSingle->variants()->create(['ukuran' => '750ml', 'warna' => 'Silver', 'stok' => 0, 'stok_gudang' => 0, 'sku' => 'SV-1']);

        // Poin 1a: Multi-variant product WITHOUT variant_id MUST fail!
        $this->actingAs($this->admin)->post('/admin/penerimaan', [
            'no_surat_jalan' => 'SJ-FAIL-VAR',
            'supplier' => 'PT Uji',
            'blind_count' => 1,
            'items' => [
                ['product_id' => $prodMulti->id, 'variant_id' => '', 'qty_klaim' => 10],
            ],
        ])->assertSessionHasErrors('items');
        $this->assertDatabaseMissing('penerimaan', ['no_surat_jalan' => 'SJ-FAIL-VAR']);

        // Poin 1b: Single-variant product WITHOUT variant_id auto-fills single variant + valid multi-variant succeeds
        $this->actingAs($this->admin)->post('/admin/penerimaan', [
            'no_surat_jalan' => 'SJ-EDIT-001',
            'supplier' => 'PT Awal',
            'assigned_to' => $this->gudang->id,
            'foto_surat_jalan' => $this->fakePhoto('sj-awal.png'),
            'blind_count' => 1,
            'items' => [
                ['product_id' => $prodMulti->id, 'variant_id' => $varPink->id, 'qty_klaim' => 12],
                ['product_id' => $prodSingle->id, 'variant_id' => '', 'qty_klaim' => 5],
            ],
        ])->assertRedirect();

        $p = Penerimaan::with('items')->where('no_surat_jalan', 'SJ-EDIT-001')->firstOrFail();
        $this->assertSame(2, $p->items->count());
        $singleItem = $p->items->firstWhere('product_id', $prodSingle->id);
        $this->assertSame($varOnly->id, (int) $singleItem->variant_id);
        $fotoAwal = $p->foto_surat_jalan;
        $this->assertNotNull($fotoAwal);

        // Poin 3a & 4: Edit page opens cleanly on Web & HP while status is 'dicatat' and shows 4-stage flow
        foreach (['web', 'hp'] as $mode) {
            $this->actingAs($this->admin)->withSession(['tampilan' => $mode])
                ->get('/admin/penerimaan/'.$p->id)
                ->assertOk()
                ->assertSee('Edit Surat Jalan');
            $this->actingAs($this->admin)->withSession(['tampilan' => $mode])
                ->get('/admin/penerimaan/'.$p->id.'/edit')
                ->assertOk()
                ->assertSee('SJ-EDIT-001')
                ->assertSee('SIMPAN PERUBAHAN SURAT JALAN');
        }
        $this->actingAs($this->admin)->withSession(['tampilan' => 'web'])
            ->get('/admin/penerimaan/baru')
            ->assertOk()
            ->assertSee('3 ACC Admin')
            ->assertSee('4 Stok Ready');

        // Edit rejects multi-variant without variant_id
        $this->actingAs($this->admin)->put('/admin/penerimaan/'.$p->id, [
            'no_surat_jalan' => 'SJ-EDIT-001-REV',
            'blind_count' => 1,
            'items' => [
                ['product_id' => $prodMulti->id, 'variant_id' => '', 'qty_klaim' => 20],
            ],
        ])->assertSessionHasErrors('items');

        // Valid edit updates header, items, PIC, preserves foto_surat_jalan & notifies new PIC (Staff Gudang B)
        $this->actingAs($this->admin)->put('/admin/penerimaan/'.$p->id, [
            'no_surat_jalan' => 'SJ-EDIT-001-REV',
            'supplier' => 'PT Revisi',
            'assigned_to' => $this->gudangB->id,
            'catatan_admin' => 'Cek dus warna hitam',
            'blind_count' => 1,
            'items' => [
                ['product_id' => $prodMulti->id, 'variant_id' => $varHitam->id, 'qty_klaim' => 25],
            ],
        ])->assertRedirect('/admin/penerimaan/'.$p->id);

        $p->refresh()->load('items');
        $this->assertSame('SJ-EDIT-001-REV', $p->no_surat_jalan);
        $this->assertSame('PT Revisi', $p->supplier);
        $this->assertSame($this->gudangB->id, (int) $p->assigned_to);
        $this->assertSame($fotoAwal, $p->foto_surat_jalan); // preserved!
        $this->assertSame(1, $p->items->count());
        $this->assertSame($varHitam->id, (int) $p->items->first()->variant_id);
        $this->assertSame(25, (int) $p->items->first()->qty_klaim);
        $this->assertTrue(AppNotification::where('user_id', $this->gudangB->id)->where('tipe', 'tugas_qc')->exists());

        // Poin 3b: Once Staff Gudang B submits QC -> Edit is STRICTLY LOCKED (both menunggu_acc & hitung_ulang)
        $it = $p->items->first();
        $this->actingAs($this->gudangB)->post('/gudang/penerimaan/'.$p->id.'/verifikasi', [
            'hasil' => [$it->id => ['lolos' => 25, 'rusak' => 0, 'salah' => 0]],
        ])->assertRedirect('/gudang/penerimaan/'.$p->id);

        $this->actingAs($this->admin)->get('/admin/penerimaan/'.$p->id.'/edit')
            ->assertRedirect('/admin/penerimaan/'.$p->id)
            ->assertSessionHasErrors('edit');
        $this->actingAs($this->admin)->put('/admin/penerimaan/'.$p->id, [
            'no_surat_jalan' => 'SJ-HACK',
            'items' => [['product_id' => $prodMulti->id, 'variant_id' => $varHitam->id, 'qty_klaim' => 99]],
        ])->assertRedirect('/admin/penerimaan/'.$p->id)
            ->assertSessionHasErrors('edit');
        $this->assertSame('SJ-EDIT-001-REV', $p->fresh()->no_surat_jalan);

        // Even during hitung_ulang, edit remains locked so Admin cannot silently change claims mid-recount
        $this->actingAs($this->admin)->post('/admin/penerimaan/'.$p->id.'/hitung-ulang', [
            'catatan_acc' => 'Cek ulang lagi warna hitamnya',
        ])->assertRedirect('/admin/penerimaan/'.$p->id);
        $this->actingAs($this->admin)->get('/admin/penerimaan/'.$p->id.'/edit')
            ->assertRedirect('/admin/penerimaan/'.$p->id)
            ->assertSessionHasErrors('edit');
    }
}

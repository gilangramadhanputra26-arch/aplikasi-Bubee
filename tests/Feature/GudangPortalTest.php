<?php

namespace Tests\Feature;

use App\Models\OpnameSesi;
use App\Models\Penerimaan;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GudangPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $gudang;

    private User $enduser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status_reseller' => 'none',
            'email_verified_at' => now(),
        ]);

        $this->gudang = User::create([
            'name' => 'Staff Gudang Test',
            'email' => 'gudang@test.local',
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

    public function test_two_bucket_qc_release_and_pull_flow(): void
    {
        $this->actingAs($this->admin)->post('/admin/penerimaan', [
            'no_surat_jalan' => 'SJ-TEST-001',
            'supplier' => 'PT Tumbler Jaya',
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

        // Staff Gudang verifies 100% pass -> enters stok_gudang ONLY, NOT catalog!
        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$penerimaan->id.'/verifikasi', [
            'hasil' => [
                $item->id => ['lolos' => 20, 'rusak' => 0, 'kurang' => 0, 'salah' => 0, 'lebih' => 0, 'catatan' => 'Sesuai semua'],
            ],
        ])->assertRedirect('/gudang/penerimaan/'.$penerimaan->id);

        $penerimaan->refresh();
        $product->refresh();
        $variant->refresh();

        $this->assertSame('diverifikasi', $penerimaan->status);
        $this->assertSame('tidak_ada', $penerimaan->status_klaim);
        $this->assertSame($this->gudang->id, $penerimaan->verified_by);
        $this->assertSame(20, (int) $variant->stok_gudang);
        $this->assertSame(20, (int) $product->stok_gudang);
        $this->assertSame(0, (int) $variant->stok);
        $this->assertSame(0, (int) $product->stok);
        $this->assertFalse((bool) $product->is_active);

        $this->assertTrue(StockMutation::where('variant_id', $variant->id)->where('sumber_stok', 'gudang')->where('tipe', 'masuk')->where('qty', 20)->exists());

        // Admin releases 8 pcs & activates catalog
        $this->actingAs($this->admin)->post('/admin/varian/'.$variant->id.'/rilis', [
            'qty' => 8,
            'aktifkan' => 1,
        ])->assertRedirect();

        $product->refresh();
        $variant->refresh();
        $this->assertSame(12, (int) $variant->stok_gudang);
        $this->assertSame(8, (int) $variant->stok);
        $this->assertTrue((bool) $product->is_active);

        // Admin pulls 3 pcs back to warehouse
        $this->actingAs($this->admin)->post('/admin/varian/'.$variant->id.'/tarik', ['qty' => 3])->assertRedirect();
        $variant->refresh();
        $this->assertSame(15, (int) $variant->stok_gudang);
        $this->assertSame(5, (int) $variant->stok);

        // Admin releases all remaining in 1 click
        $this->actingAs($this->admin)->post('/admin/produk/'.$product->id.'/rilis-semua')->assertRedirect();
        $product->refresh();
        $variant->refresh();
        $this->assertSame(0, (int) $variant->stok_gudang);
        $this->assertSame(20, (int) $variant->stok);
    }

    public function test_four_discrepancy_qc_validation_and_supplier_claim_flow(): void
    {
        $product = Product::create([
            'nama' => 'Tumbler Uji Klaim',
            'deskripsi' => 'Uji',
            'kategori' => 'Tumbler',
            'berat_gram' => 250,
            'stok' => 10,
            'stok_gudang' => 0,
            'harga_enduser' => 90000,
            'harga_reseller' => 65000,
            'min_reseller' => 6,
            'is_active' => true,
        ]);
        $variant = $product->variants()->create([
            'ukuran' => '500ml',
            'warna' => 'Hitam',
            'stok' => 10,
            'stok_gudang' => 0,
            'sku' => 'TEST-KLM-1',
        ]);

        $this->actingAs($this->admin)->post('/admin/penerimaan', [
            'no_surat_jalan' => 'SJ-KLAIM-01',
            'supplier' => 'PT Supplier Uji',
            'items' => [
                ['product_id' => $product->id, 'variant_id' => $variant->id, 'qty_klaim' => 50],
            ],
        ])->assertRedirect();

        $penerimaan = Penerimaan::with('items')->where('no_surat_jalan', 'SJ-KLAIM-01')->firstOrFail();
        $item = $penerimaan->items->first();

        // Invalid sum must be rejected (40+2+1+0 = 43 != 50)
        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$penerimaan->id.'/verifikasi', [
            'hasil' => [
                $item->id => ['lolos' => 40, 'rusak' => 2, 'kurang' => 1, 'salah' => 0, 'lebih' => 0],
            ],
        ])->assertSessionHasErrors('hasil');

        $penerimaan->refresh();
        $this->assertSame('dicatat', $penerimaan->status);

        // Valid 4-discrepancy split: 42 lolos + 4 rusak + 3 kurang + 1 salah = 50, +2 lebih
        $this->actingAs($this->gudang)->post('/gudang/penerimaan/'.$penerimaan->id.'/verifikasi', [
            'hasil' => [
                $item->id => [
                    'lolos' => 42,
                    'rusak' => 4,
                    'kurang' => 3,
                    'salah' => 1,
                    'lebih' => 2,
                    'catatan' => '4 penyok, 3 kurang, 1 salah warna',
                ],
            ],
        ])->assertRedirect('/gudang/penerimaan/'.$penerimaan->id);

        $penerimaan->refresh();
        $variant->refresh();
        $this->assertSame('bermasalah', $penerimaan->status);
        $this->assertSame('menunggu_supplier', $penerimaan->status_klaim);
        $this->assertSame(42, (int) $variant->stok_gudang);
        $this->assertSame(10, (int) $variant->stok); // catalog untouched!
        $this->assertStringContainsString('Rusak: 4', $penerimaan->teksBeritaAcaraWa());
        $this->assertStringContainsString('Kurang kirim: 3', $penerimaan->teksBeritaAcaraWa());
        $this->assertStringContainsString('Salah varian/barang: 1', $penerimaan->teksBeritaAcaraWa());

        // Admin renders detail & updates claim status
        $this->actingAs($this->admin)->withSession(['tampilan' => 'web'])
            ->get('/admin/penerimaan/'.$penerimaan->id)
            ->assertOk()
            ->assertSee('Tindak Lanjut Klaim Supplier');

        $this->actingAs($this->admin)->put('/admin/penerimaan/'.$penerimaan->id.'/klaim', [
            'status_klaim' => 'refund_potong_tagihan',
            'catatan_klaim' => 'Supplier setuju potong invoice',
        ])->assertRedirect();

        $penerimaan->refresh();
        $this->assertSame('refund_potong_tagihan', $penerimaan->status_klaim);
        $this->assertNotNull($penerimaan->tindak_lanjut_at);
    }

    public function test_warehouse_opname_and_manual_stock_out_are_isolated_from_catalog(): void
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

        // Manual stock out reduces stok_gudang only
        $this->actingAs($this->gudang)->post('/gudang/stok-keluar', [
            'variant_id' => $variant->id,
            'qty' => 2,
            'alasan' => 'rusak',
            'catatan' => 'Jatuh di rak',
        ])->assertRedirect('/gudang/mutasi');

        $variant->refresh();
        $this->assertSame(40, (int) $variant->stok_gudang);
        $this->assertSame(15, (int) $variant->stok);

        // Over-deduct blocked
        $this->actingAs($this->gudang)->post('/gudang/stok-keluar', [
            'variant_id' => $variant->id,
            'qty' => 999,
            'alasan' => 'hilang',
        ])->assertSessionHasErrors('qty');

        // Start warehouse opname
        $this->actingAs($this->gudang)->post('/gudang/opname/mulai', ['cakupan' => 'ready_gudang'])->assertRedirect();
        $sesi = OpnameSesi::where('sumber_stok', 'gudang')->where('status', 'jalan')->firstOrFail();

        // Admin opname cannot open a gudang opname session
        $this->actingAs($this->admin)->get('/admin/opname/'.$sesi->id)->assertNotFound();

        // Count physical = 39 (-1 small diff, no photo required)
        $this->actingAs($this->gudang)->post('/gudang/opname/'.$sesi->id.'/hitung', [
            'fisik' => [$variant->id => 39],
            'next' => 1,
        ])->assertRedirect('/gudang/opname/'.$sesi->id.'/review');

        $this->actingAs($this->gudang)->get('/gudang/opname/'.$sesi->id.'/review')->assertOk();

        $this->actingAs($this->gudang)->post('/gudang/opname/'.$sesi->id.'/sahkan')->assertRedirect('/gudang/opname');

        $sesi->refresh();
        $variant->refresh();
        $product->refresh();

        $this->assertSame('selesai', $sesi->status);
        $this->assertSame(39, (int) $variant->stok_gudang);
        $this->assertSame(39, (int) $product->stok_gudang);
        $this->assertSame(15, (int) $variant->stok);
        $this->assertSame(15, (int) $product->stok);
    }
}

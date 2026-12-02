<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'stok_gudang')) {
                $table->integer('stok_gudang')->default(0)->after('stok');
                $table->index('stok_gudang', 'products_stok_gudang_idx');
            }
        });

        Schema::table('product_variants', function (Blueprint $table) {
            if (! Schema::hasColumn('product_variants', 'stok_gudang')) {
                $table->integer('stok_gudang')->default(0)->after('stok');
                $table->index('stok_gudang', 'product_variants_stok_gudang_idx');
            }
        });

        Schema::table('penerimaan', function (Blueprint $table) {
            if (! Schema::hasColumn('penerimaan', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('penerimaan', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('penerimaan', 'status_klaim')) {
                $table->string('status_klaim', 30)->default('tidak_ada')->after('verified_at');
                $table->index('status_klaim', 'penerimaan_status_klaim_idx');
            }
            if (! Schema::hasColumn('penerimaan', 'catatan_klaim')) {
                $table->text('catatan_klaim')->nullable()->after('status_klaim');
            }
            if (! Schema::hasColumn('penerimaan', 'tindak_lanjut_at')) {
                $table->timestamp('tindak_lanjut_at')->nullable()->after('catatan_klaim');
            }
        });

        Schema::table('penerimaan_items', function (Blueprint $table) {
            if (! Schema::hasColumn('penerimaan_items', 'qty_kurang')) {
                $table->integer('qty_kurang')->default(0)->after('qty_rusak');
            }
            if (! Schema::hasColumn('penerimaan_items', 'qty_salah')) {
                $table->integer('qty_salah')->default(0)->after('qty_kurang');
            }
            if (! Schema::hasColumn('penerimaan_items', 'qty_lebih')) {
                $table->integer('qty_lebih')->default(0)->after('qty_salah');
            }
            if (! Schema::hasColumn('penerimaan_items', 'foto_bukti')) {
                $table->string('foto_bukti')->nullable()->after('catatan');
            }
        });

        Schema::table('stock_mutations', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_mutations', 'sumber_stok')) {
                $table->string('sumber_stok', 20)->default('katalog')->after('tipe');
                $table->index(['sumber_stok', 'created_at'], 'stock_mutations_sumber_created_idx');
            }
        });

        Schema::table('opname_sesi', function (Blueprint $table) {
            if (! Schema::hasColumn('opname_sesi', 'sumber_stok')) {
                $table->string('sumber_stok', 20)->default('katalog')->after('cakupan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('opname_sesi', function (Blueprint $table) {
            if (Schema::hasColumn('opname_sesi', 'sumber_stok')) {
                $table->dropColumn('sumber_stok');
            }
        });

        Schema::table('stock_mutations', function (Blueprint $table) {
            if (Schema::hasColumn('stock_mutations', 'sumber_stok')) {
                $table->dropIndex('stock_mutations_sumber_created_idx');
                $table->dropColumn('sumber_stok');
            }
        });

        Schema::table('penerimaan_items', function (Blueprint $table) {
            $cols = array_filter(['qty_kurang', 'qty_salah', 'qty_lebih', 'foto_bukti'], fn ($c) => Schema::hasColumn('penerimaan_items', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('penerimaan', function (Blueprint $table) {
            if (Schema::hasColumn('penerimaan', 'verified_by')) {
                $table->dropForeign(['verified_by']);
            }
            if (Schema::hasColumn('penerimaan', 'status_klaim')) {
                $table->dropIndex('penerimaan_status_klaim_idx');
            }
            $cols = array_filter(['verified_by', 'verified_at', 'status_klaim', 'catatan_klaim', 'tindak_lanjut_at'], fn ($c) => Schema::hasColumn('penerimaan', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'stok_gudang')) {
                $table->dropIndex('product_variants_stok_gudang_idx');
                $table->dropColumn('stok_gudang');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'stok_gudang')) {
                $table->dropIndex('products_stok_gudang_idx');
                $table->dropColumn('stok_gudang');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerimaan', function (Blueprint $table) {
            if (! Schema::hasColumn('penerimaan', 'assigned_to')) {
                $table->foreignId('assigned_to')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
                $table->index('assigned_to', 'penerimaan_assigned_to_idx');
            }
            if (! Schema::hasColumn('penerimaan', 'blind_count')) {
                $table->boolean('blind_count')->default(true)->after('status');
            }
            if (! Schema::hasColumn('penerimaan', 'catatan_admin')) {
                $table->text('catatan_admin')->nullable()->after('supplier');
            }
            if (! Schema::hasColumn('penerimaan', 'foto_surat_jalan')) {
                $table->string('foto_surat_jalan')->nullable()->after('catatan_admin');
            }
        });

        Schema::table('stock_mutations', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_mutations', 'foto_bukti')) {
                $table->string('foto_bukti')->nullable()->after('keterangan');
            }
        });

        if (! Schema::hasTable('app_notifications')) {
            Schema::create('app_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('tipe', 40)->default('info');
                $table->string('judul', 160);
                $table->text('pesan');
                $table->string('tautan', 255)->nullable();
                $table->string('level', 15)->default('info'); // info, waspada, bahaya
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'read_at', 'created_at'], 'app_notif_user_read_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');

        Schema::table('stock_mutations', function (Blueprint $table) {
            if (Schema::hasColumn('stock_mutations', 'foto_bukti')) {
                $table->dropColumn('foto_bukti');
            }
        });

        Schema::table('penerimaan', function (Blueprint $table) {
            if (Schema::hasColumn('penerimaan', 'assigned_to')) {
                $table->dropForeign(['assigned_to']);
                $table->dropIndex('penerimaan_assigned_to_idx');
                $table->dropColumn('assigned_to');
            }
            foreach (['blind_count', 'catatan_admin', 'foto_surat_jalan'] as $col) {
                if (Schema::hasColumn('penerimaan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerimaan', function (Blueprint $table) {
            if (! Schema::hasColumn('penerimaan', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('verified_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('penerimaan', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('verified_at');
            }
            if (! Schema::hasColumn('penerimaan', 'catatan_acc')) {
                $table->text('catatan_acc')->nullable()->after('catatan_admin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penerimaan', function (Blueprint $table) {
            if (Schema::hasColumn('penerimaan', 'approved_by')) {
                $table->dropForeign(['approved_by']);
                $table->dropColumn('approved_by');
            }
            foreach (['approved_at', 'catatan_acc'] as $col) {
                if (Schema::hasColumn('penerimaan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

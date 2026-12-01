<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'stok'], 'products_active_stok_idx');
            $table->index(['is_active', 'kategori'], 'products_active_kategori_idx');
            $table->index(['is_active', 'harga_enduser'], 'products_active_harga_idx');
            $table->index('deleted_at', 'products_deleted_at_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'orders_status_created_idx');
            $table->index(['created_at', 'status'], 'orders_created_status_idx');
            $table->index(['user_id', 'status', 'created_at'], 'orders_user_status_created_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'status_reseller', 'created_at'], 'users_role_reseller_created_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['aksi', 'created_at'], 'activity_logs_aksi_created_idx');
        });

        Schema::table('stock_mutations', function (Blueprint $table) {
            $table->index('created_at', 'stock_mutations_created_idx');
            $table->index(['tipe', 'created_at'], 'stock_mutations_tipe_created_idx');
        });

        Schema::table('returs', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'returs_status_created_idx');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->index(['is_active', 'khusus', 'berlaku_sampai'], 'vouchers_active_khusus_idx');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['product_id', 'created_at'], 'reviews_product_created_idx');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->index(['order_id', 'tipe_harga'], 'order_items_order_tipe_idx');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->index('created_at', 'notification_logs_created_idx');
            $table->index('status', 'notification_logs_status_idx');
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->index(['is_active', 'urutan'], 'faqs_active_urutan_idx');
        });

        Schema::table('opname_sesi', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'opname_sesi_status_created_idx');
        });

        Schema::table('penerimaan', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'penerimaan_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_active_stok_idx');
            $table->dropIndex('products_active_kategori_idx');
            $table->dropIndex('products_active_harga_idx');
            $table->dropIndex('products_deleted_at_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_created_idx');
            $table->dropIndex('orders_created_status_idx');
            $table->dropIndex('orders_user_status_created_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_reseller_created_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_aksi_created_idx');
        });

        Schema::table('stock_mutations', function (Blueprint $table) {
            $table->dropIndex('stock_mutations_created_idx');
            $table->dropIndex('stock_mutations_tipe_created_idx');
        });

        Schema::table('returs', function (Blueprint $table) {
            $table->dropIndex('returs_status_created_idx');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex('vouchers_active_khusus_idx');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_product_created_idx');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('order_items_order_tipe_idx');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex('notification_logs_created_idx');
            $table->dropIndex('notification_logs_status_idx');
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->dropIndex('faqs_active_urutan_idx');
        });

        Schema::table('opname_sesi', function (Blueprint $table) {
            $table->dropIndex('opname_sesi_status_created_idx');
        });

        Schema::table('penerimaan', function (Blueprint $table) {
            $table->dropIndex('penerimaan_status_created_idx');
        });
    }
};

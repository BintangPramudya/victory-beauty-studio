<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->enum('tipe_promo', ['minimal_pembelian', 'promo_produk', 'promo_paket'])->default('minimal_pembelian')->after('tipe_diskon');
            $table->boolean('stackable')->default(false)->after('tipe_promo');
            $table->integer('prioritas')->default(0)->after('stackable');
            $table->integer('batas_penggunaan')->nullable()->after('prioritas');
            $table->integer('terpakai')->default(0)->after('batas_penggunaan');
            $table->foreignId('target_product_id')->nullable()->after('terpakai')->constrained('products')->nullOnDelete();
            $table->foreignId('target_package_id')->nullable()->after('target_product_id')->constrained('packages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->dropForeign(['target_product_id', 'target_package_id']);
            $table->dropColumn(['tipe_promo', 'stackable', 'prioritas', 'batas_penggunaan', 'terpakai', 'target_product_id', 'target_package_id']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('promo_id')->nullable()->constrained('promos')->nullOnDelete();
            $table->string('promo_name_snapshot')->nullable();
            $table->string('promo_code_snapshot')->nullable();
            $table->string('discount_type_snapshot')->nullable();
            $table->decimal('discount_value_snapshot', 15, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['promo_id']);
            $table->dropColumn([
                'promo_id',
                'promo_name_snapshot',
                'promo_code_snapshot',
                'discount_type_snapshot',
                'discount_value_snapshot'
            ]);
        });
    }
};

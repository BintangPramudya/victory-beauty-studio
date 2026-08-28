<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->foreignId('therapist_id')->nullable()->after('transaction_id')->constrained('therapists')->nullOnDelete();
            $table->enum('item_type', ['normal', 'package', 'manual'])->default('normal')->after('product_id');
            $table->decimal('original_price', 15, 2)->nullable()->after('item_type');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('original_price');
            $table->decimal('final_price', 15, 2)->nullable()->after('discount_amount');
            $table->string('manual_item_name')->nullable()->after('final_price');
            $table->foreignId('product_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropForeign(['therapist_id']);
            $table->dropColumn(['therapist_id', 'item_type', 'original_price', 'discount_amount', 'final_price', 'manual_item_name']);
            $table->foreignId('product_id')->nullable(false)->change();
        });
    }
};

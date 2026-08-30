<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->after('product_id')
                ->constrained('purchase_orders')
                ->nullOnDelete();
            $table->foreignId('purchase_order_item_id')
                ->nullable()
                ->after('purchase_order_id')
                ->constrained('purchase_order_items')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropForeign(['purchase_order_item_id']);
            $table->dropForeign(['purchase_order_id']);
            $table->dropColumn(['purchase_order_id', 'purchase_order_item_id']);
        });
    }
};

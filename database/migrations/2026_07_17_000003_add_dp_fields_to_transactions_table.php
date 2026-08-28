<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('dp_amount', 15, 2)->nullable()->after('discount');
            $table->string('dp_method')->nullable()->after('dp_amount');
            $table->decimal('remaining_balance', 15, 2)->nullable()->after('dp_method');
            $table->enum('payment_status', ['lunas', 'belum_lunas'])->default('lunas')->after('remaining_balance');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['dp_amount', 'dp_method', 'remaining_balance', 'payment_status']);
        });
    }
};

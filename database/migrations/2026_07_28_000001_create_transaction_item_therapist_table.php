<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_item_therapist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_item_id')->constrained('transaction_items')->onDelete('cascade');
            $table->foreignId('therapist_id')->constrained('therapists')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['transaction_item_id', 'therapist_id'], 'ti_therapist_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_item_therapist');
    }
};

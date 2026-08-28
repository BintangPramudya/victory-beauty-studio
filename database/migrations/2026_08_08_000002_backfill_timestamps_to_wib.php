<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill existing timestamps (+7 jam) karena timezone aplikasi
     * diubah dari UTC ke Asia/Jakarta (WIB). Kolom yang diproses:
     * created_at, updated_at, deleted_at pada semua tabel yang memilikinya.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $timestampColumns = ['created_at', 'updated_at', 'deleted_at'];

        $tables = DB::select("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");

        foreach ($tables as $tableRow) {
            $table = $tableRow->TABLE_NAME;

            $columns = DB::select(
                "SELECT COLUMN_NAME FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                 AND TABLE_NAME = ?
                 AND COLUMN_NAME IN (?, ?, ?)",
                [$table, ...$timestampColumns]
            );

            if (empty($columns)) {
                continue;
            }

            foreach ($columns as $column) {
                DB::statement("UPDATE `{$table}` SET `{$column->COLUMN_NAME}` = DATE_ADD(`{$column->COLUMN_NAME}`, INTERVAL 7 HOUR) WHERE `{$column->COLUMN_NAME}` IS NOT NULL");
            }
        }
    }

    public function down(): void
    {
        // Tidak ada operasi rollback yang aman (timestamps lama sudah tidak bisa dipulihkan).
    }
};

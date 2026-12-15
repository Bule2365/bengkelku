<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $schemaSql = File::get(database_path('db/01_schema.sql'));
        $seedSql = File::get(database_path('db/02_seed.sql'));

        DB::unprepared($schemaSql);
        DB::unprepared($seedSql);
    }

    public function down(): void
    {
        // Tidak ada down: baseline tidak dapat di-rollback (db/ tidak boleh diubah)
    }
};

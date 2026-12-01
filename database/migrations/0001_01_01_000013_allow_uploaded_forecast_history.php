<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE historical_imports DROP CHECK historical_import_kind,
            ADD CONSTRAINT historical_import_kind CHECK (data_kind IN ('synthetic', 'actual', 'uploaded'))");
    }

    public function down(): void
    {
        if (DB::table('historical_imports')->where('data_kind', 'uploaded')->exists()) {
            throw new RuntimeException('Histori unggahan masih tersimpan.');
        }

        DB::statement("ALTER TABLE historical_imports DROP CHECK historical_import_kind,
            ADD CONSTRAINT historical_import_kind CHECK (data_kind IN ('synthetic', 'actual'))");
    }
};

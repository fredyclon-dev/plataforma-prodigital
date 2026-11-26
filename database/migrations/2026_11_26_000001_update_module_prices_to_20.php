<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Precio único de 20 EUR/mes por módulo (decisión comercial 26/11/2026). */
    public function up(): void
    {
        DB::table('modules')->update(['monthly_price' => 20.00]);
    }

    public function down(): void
    {
        // Los precios anteriores (29–79 EUR) no se restauran automáticamente.
    }
};

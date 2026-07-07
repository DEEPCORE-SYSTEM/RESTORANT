<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MODIFY COLUMN ENUM es sintaxis exclusiva de MySQL; en SQLite (tests) se omite
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pagos MODIFY COLUMN metodo_pago ENUM('efectivo', 'tarjeta_credito', 'tarjeta_debito', 'transferencia', 'yape', 'plin', 'bcp', 'interbank', 'otro') DEFAULT 'efectivo'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pagos MODIFY COLUMN metodo_pago ENUM('efectivo', 'tarjeta_credito', 'tarjeta_debito', 'transferencia', 'otro') DEFAULT 'efectivo'");
        }
    }
};

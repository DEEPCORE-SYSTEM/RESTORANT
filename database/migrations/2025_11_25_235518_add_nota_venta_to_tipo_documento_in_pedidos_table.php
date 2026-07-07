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
        // Modificar el ENUM para incluir 'nota_venta'
        // MySQL requiere modificar toda la definición del ENUM; en SQLite (tests) se omite
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `pedidos` MODIFY COLUMN `tipo_documento` ENUM('boleta', 'factura', 'nota_venta') DEFAULT 'boleta'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir a solo 'boleta' y 'factura'
        // Primero actualizar cualquier registro con 'nota_venta' a 'boleta'
        DB::statement("UPDATE `pedidos` SET `tipo_documento` = 'boleta' WHERE `tipo_documento` = 'nota_venta'");
        
        // Luego modificar el ENUM
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `pedidos` MODIFY COLUMN `tipo_documento` ENUM('boleta', 'factura') DEFAULT 'boleta'");
        }
    }
};

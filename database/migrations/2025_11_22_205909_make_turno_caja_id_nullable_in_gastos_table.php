<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->foreignId('turno_caja_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            // Primero eliminar la foreign key constraint si existe
            $table->dropForeign(['turno_caja_id']);
            $table->foreignId('turno_caja_id')->nullable(false)->change();
            $table->foreign('turno_caja_id')->references('id')->on('turnos_caja')->onDelete('restrict');
        });
    }
};

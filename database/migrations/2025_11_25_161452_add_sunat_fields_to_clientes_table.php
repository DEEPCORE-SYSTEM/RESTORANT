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
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('estado')->nullable()->after('direccion')->comment('Estado del contribuyente (ACTIVO, BAJA, etc.)');
            $table->string('condicion')->nullable()->after('estado')->comment('Condición del contribuyente (HABIDO, NO HABIDO)');
            $table->string('ubigeo', 6)->nullable()->after('condicion')->comment('Código de ubigeo');
            $table->string('distrito')->nullable()->after('ubigeo');
            $table->string('provincia')->nullable()->after('distrito');
            $table->string('departamento')->nullable()->after('provincia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['estado', 'condicion', 'ubigeo', 'distrito', 'provincia', 'departamento']);
        });
    }
};

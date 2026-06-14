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
        
        if (Schema::hasTable('turnos_caja')) {
            Schema::table('turnos_caja', function (Blueprint $table) {
                $table->json('billetes_apertura')->nullable()->after('observaciones_apertura');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        
        if (Schema::hasTable('turnos_caja')) {
            Schema::table('turnos_caja', function (Blueprint $table) {
                $table->dropColumn('billetes_apertura');
            });
        }
    }
};


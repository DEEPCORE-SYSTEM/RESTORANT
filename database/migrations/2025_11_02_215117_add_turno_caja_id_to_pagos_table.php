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
        Schema::table('pagos', function (Blueprint $table) {
            if (!Schema::hasColumn('pagos', 'turno_caja_id')) {
                $table->foreignId('turno_caja_id')->nullable()->after('cajero_id')->constrained('turnos_caja')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            if (Schema::hasColumn('pagos', 'turno_caja_id')) {
                $table->dropForeign(['turno_caja_id']);
                $table->dropColumn('turno_caja_id');
            }
        });
    }
};

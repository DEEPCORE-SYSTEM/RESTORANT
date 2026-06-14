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
        if (!Schema::hasTable('turnos_caja')) {
            Schema::create('turnos_caja', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cajero_id')->constrained('users')->onDelete('restrict');
                $table->decimal('monto_apertura', 10, 2)->default(0);
                $table->decimal('monto_cierre', 10, 2)->nullable();
                $table->decimal('monto_esperado', 10, 2)->nullable();
                $table->decimal('diferencia', 10, 2)->nullable();
                $table->timestamp('fecha_apertura')->useCurrent();
                $table->timestamp('fecha_cierre')->nullable();
                $table->enum('estado', ['abierta', 'cerrada'])->default('abierta');
                $table->text('observaciones_apertura')->nullable();
                $table->text('observaciones_cierre')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('turnos_caja');
    }
};

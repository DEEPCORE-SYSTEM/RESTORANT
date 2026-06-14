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
        Schema::create('detalle_comanda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comanda_id')->constrained('comandas')->onDelete('cascade');
            $table->foreignId('detalle_pedido_id')->constrained('detalle_pedido')->onDelete('cascade');
            $table->integer('cantidad');
            $table->enum('estado', ['pendiente', 'preparando', 'listo'])->default('pendiente');
            $table->timestamp('marcado_listo_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_comanda');
    }
};

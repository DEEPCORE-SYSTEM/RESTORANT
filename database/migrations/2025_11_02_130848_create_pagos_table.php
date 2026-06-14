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
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->onDelete('restrict');
            $table->foreignId('cajero_id')->constrained('users')->onDelete('restrict');
            $table->enum('metodo_pago', ['efectivo', 'tarjeta_credito', 'tarjeta_debito', 'transferencia', 'otro'])->default('efectivo');
            $table->decimal('monto', 10, 2);
            $table->string('referencia')->nullable(); 
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};

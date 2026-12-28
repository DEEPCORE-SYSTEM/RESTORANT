<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones_caja', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 191)->unique();
            $table->string('tipo', 60)->index();
            $table->string('canal', 40)->default('caja')->index();
            $table->string('prioridad', 20)->default('normal');
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->nullOnDelete();
            $table->foreignId('mesa_id')->nullable()->constrained('mesas')->nullOnDelete();
            $table->foreignId('comanda_id')->nullable()->constrained('comandas')->nullOnDelete();
            $table->foreignId('turno_caja_id')->nullable()->constrained('turnos_caja')->nullOnDelete();
            $table->foreignId('emisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('titulo', 160);
            $table->text('mensaje');
            $table->json('payload')->nullable();
            $table->boolean('mostrar_alerta')->default(true);
            $table->timestamp('leida_at')->nullable()->index();
            $table->foreignId('leida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['canal', 'id']);
            $table->index(['turno_caja_id', 'id']);
            $table->index(['leida_at', 'mostrar_alerta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones_caja');
    }
};

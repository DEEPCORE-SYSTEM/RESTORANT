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
        if (!Schema::hasTable('clientes')) {
            Schema::create('clientes', function (Blueprint $table) {
                $table->id();
                $table->enum('tipo_documento', ['dni', 'ruc', 'ce', 'passport'])->default('dni');
                $table->string('numero_documento', 50)->unique();
                $table->string('nombre')->nullable();
                $table->string('razon_social')->nullable(); 
                $table->string('email')->nullable();
                $table->string('telefono')->nullable();
                $table->string('direccion')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};

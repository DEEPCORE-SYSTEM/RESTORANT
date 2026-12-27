<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('secuencias')) {
            Schema::create('secuencias', function (Blueprint $table) {
                $table->id();
                $table->string('clave', 80)->unique();
                $table->unsignedBigInteger('ultimo_valor')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('secuencias');
    }
};

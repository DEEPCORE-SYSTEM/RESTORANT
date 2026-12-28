<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades_medida', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 80);
            $table->string('abreviatura', 20);
            $table->boolean('permite_decimales')->default(false);
            $table->unsignedTinyInteger('decimales')->default(2);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        $now = now();
        $base = [
            ['codigo' => 'unidad', 'nombre' => 'Unidad', 'abreviatura' => 'und', 'permite_decimales' => false, 'decimales' => 0, 'activa' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'kg', 'nombre' => 'Kilogramo', 'abreviatura' => 'kg', 'permite_decimales' => true, 'decimales' => 2, 'activa' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'gramo', 'nombre' => 'Gramo', 'abreviatura' => 'g', 'permite_decimales' => true, 'decimales' => 2, 'activa' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'litro', 'nombre' => 'Litro', 'abreviatura' => 'L', 'permite_decimales' => true, 'decimales' => 2, 'activa' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'ml', 'nombre' => 'Mililitro', 'abreviatura' => 'ml', 'permite_decimales' => true, 'decimales' => 2, 'activa' => true, 'created_at' => $now, 'updated_at' => $now],
            ['codigo' => 'mt', 'nombre' => 'Metro', 'abreviatura' => 'm', 'permite_decimales' => true, 'decimales' => 2, 'activa' => true, 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('unidades_medida')->insertOrIgnore($base);
    }

    public function down(): void
    {
        Schema::dropIfExists('unidades_medida');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario', function (Blueprint $table) {
            $table->decimal('stock_actual', 12, 3)->default(0)->change();
            $table->decimal('stock_minimo', 12, 3)->default(0)->change();
            $table->foreignId('unidad_medida_id')
                ->nullable()
                ->after('unidad_medida')
                ->constrained('unidades_medida')
                ->nullOnDelete();
        });

        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->decimal('cantidad', 12, 3)->change();
        });

        // Backfill unidad_medida_id en registros de inventario existentes
        $unidades = DB::table('unidades_medida')->get();
        $mapa = [];
        foreach ($unidades as $u) {
            $mapa[mb_strtolower($u->codigo)] = $u->id;
            $mapa[mb_strtolower($u->abreviatura)] = $u->id;
            $mapa[mb_strtolower($u->nombre)] = $u->id;
        }

        $inventarios = DB::table('inventario')->select('id', 'unidad_medida')->get();
        foreach ($inventarios as $inv) {
            $clave = mb_strtolower(trim((string) $inv->unidad_medida));
            $unidadId = $mapa[$clave] ?? ($mapa['unidad'] ?? null);
            if ($unidadId !== null) {
                DB::table('inventario')
                    ->where('id', $inv->id)
                    ->update(['unidad_medida_id' => $unidadId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('inventario', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unidad_medida_id');
            $table->integer('stock_actual')->default(0)->change();
            $table->integer('stock_minimo')->default(0)->change();
        });

        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->integer('cantidad')->change();
        });
    }
};

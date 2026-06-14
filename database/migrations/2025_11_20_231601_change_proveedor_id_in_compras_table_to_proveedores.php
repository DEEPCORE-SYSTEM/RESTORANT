<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropForeign(['proveedor_id']);
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->foreignId('proveedor_id')
                ->nullable()
                ->change()
                ->constrained('proveedores')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropForeign(['proveedor_id']);
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->foreignId('proveedor_id')
                ->nullable()
                ->change()
                ->constrained('clientes')
                ->onDelete('set null');
        });
    }
};

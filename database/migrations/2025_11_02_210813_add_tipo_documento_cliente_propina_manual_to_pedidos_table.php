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
        Schema::table('pedidos', function (Blueprint $table) {
            
            if (!Schema::hasColumn('pedidos', 'tipo_documento')) {
                $table->enum('tipo_documento', ['boleta', 'factura'])->default('boleta')->after('total');
            }
            
            
            if (!Schema::hasColumn('pedidos', 'cliente_id')) {
                if (Schema::hasTable('clientes')) {
                    $table->foreignId('cliente_id')->nullable()->constrained('clientes')->onDelete('set null')->after('mesero_id');
                } else {
                    $table->unsignedBigInteger('cliente_id')->nullable()->after('mesero_id');
                }
            }
            
            
            if (!Schema::hasColumn('pedidos', 'propina_manual')) {
                $table->boolean('propina_manual')->default(false)->after('propina');
            }
            
            
            if (!Schema::hasColumn('pedidos', 'propina_manual_monto')) {
                $table->decimal('propina_manual_monto', 10, 2)->nullable()->after('propina_manual');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign(['cliente_id']);
            $table->dropColumn(['tipo_documento', 'cliente_id', 'propina_manual', 'propina_manual_monto']);
        });
    }
};

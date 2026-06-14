<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            
            $table->dropForeign(['mesa_id']);
            
            
            $table->unsignedBigInteger('mesa_id')->nullable()->change();
            
            
            $table->foreign('mesa_id')->references('id')->on('mesas')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        
        DB::statement('UPDATE pedidos SET mesa_id = 1 WHERE mesa_id IS NULL');
        
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign(['mesa_id']);
            $table->unsignedBigInteger('mesa_id')->nullable(false)->change();
            $table->foreign('mesa_id')->references('id')->on('mesas')->onDelete('restrict');
        });
    }
};

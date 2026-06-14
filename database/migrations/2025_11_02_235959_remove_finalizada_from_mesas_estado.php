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
        
        if (Schema::hasTable('mesas')) {
            
            try {
                DB::table('mesas')
                    ->where('estado', 'finalizada')
                    ->update(['estado' => 'libre']);
            } catch (\Exception $e) {
                
            }

            
            DB::statement("ALTER TABLE mesas MODIFY COLUMN estado ENUM('libre', 'ocupada', 'en_preparacion', 'lista', 'pagando', 'limpieza') DEFAULT 'libre'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        
        DB::statement("ALTER TABLE mesas MODIFY COLUMN estado ENUM('libre', 'ocupada', 'en_preparacion', 'lista', 'pagando', 'limpieza', 'finalizada') DEFAULT 'libre'");
    }
};


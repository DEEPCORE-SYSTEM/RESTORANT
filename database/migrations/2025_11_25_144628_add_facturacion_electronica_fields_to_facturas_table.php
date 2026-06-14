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
        Schema::table('facturas', function (Blueprint $table) {
            $table->boolean('facturacion_electronica')->default(false)->after('estado');
            $table->string('cufe')->nullable()->after('facturacion_electronica');
            $table->text('qr_code')->nullable()->after('cufe'); // Cambiado a TEXT para almacenar SVG en base64
            $table->text('url_factura_electronica')->nullable()->after('qr_code');
            $table->enum('estado_electronico', ['pendiente', 'enviada', 'aceptada', 'rechazada', 'error'])->nullable()->after('url_factura_electronica');
            $table->text('mensaje_error')->nullable()->after('estado_electronico');
            $table->json('respuesta_geeter')->nullable()->after('mensaje_error');
            $table->timestamp('fecha_envio_electronico')->nullable()->after('respuesta_geeter');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->dropColumn([
                'facturacion_electronica',
                'cufe',
                'qr_code',
                'url_factura_electronica',
                'estado_electronico',
                'mensaje_error',
                'respuesta_geeter',
                'fecha_envio_electronico',
            ]);
        });
    }
};

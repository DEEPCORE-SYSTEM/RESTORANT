<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    protected $fillable = [
        'pedido_id',
        'numero_factura',
        'cliente_nombre',
        'cliente_nit',
        'subtotal',
        'impuesto',
        'propina',
        'descuento',
        'total',
        'estado',
        'fecha_emision',
        'facturacion_electronica',
        'cufe',
        'qr_code',
        'url_factura_electronica',
        'estado_electronico',
        'mensaje_error',
        'respuesta_geeter',
        'fecha_envio_electronico',
    ];

    protected $hidden = [
        'respuesta_geeter',
        'mensaje_error',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'propina' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total' => 'decimal:2',
            'fecha_emision' => 'datetime',
            'fecha_envio_electronico' => 'datetime',
            'facturacion_electronica' => 'boolean',
            'respuesta_geeter' => 'array',
        ];
    }

    
    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    /**
     * Verifica si la factura tiene facturación electrónica
     */
    public function tieneFacturacionElectronica(): bool
    {
        return $this->facturacion_electronica && !empty($this->cufe);
    }

    /**
     * Verifica si la factura electrónica fue aceptada
     */
    public function estaAceptadaElectronica(): bool
    {
        return $this->estado_electronico === 'aceptada';
    }

    /**
     * Verifica si la factura electrónica tiene errores
     */
    public function tieneErrorElectronico(): bool
    {
        return in_array($this->estado_electronico, ['error', 'rechazada']);
    }

    /**
     * Obtiene el estado de la factura electrónica formateado
     */
    public function getEstadoElectronicoFormateadoAttribute(): string
    {
        return match($this->estado_electronico) {
            'pendiente' => __('facturas.status_pendiente'),
            'enviada' => __('facturas.status_enviada'),
            'aceptada' => __('facturas.status_aceptada'),
            'rechazada' => __('facturas.status_rechazada'),
            'error' => __('facturas.status_error'),
            default => __('facturas.status_not_applicable'),
        };
    }
}

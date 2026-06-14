<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Proveedor;

class Compra extends Model
{
    protected $fillable = [
        'proveedor_id',
        'usuario_id',
        'numero_documento',
        'tipo_documento',
        'estado',
        'subtotal',
        'impuesto',
        'descuento',
        'total',
        'monto_pagado',
        'monto_adeudado',
        'fecha_compra',
        'fecha_vencimiento',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total' => 'decimal:2',
            'monto_pagado' => 'decimal:2',
            'monto_adeudado' => 'decimal:2',
            'fecha_compra' => 'date',
            'fecha_vencimiento' => 'date',
        ];
    }

    
    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function detalles()
    {
        return $this->hasMany(DetalleCompra::class);
    }

    public function pagos()
    {
        return $this->hasMany(PagoCompra::class);
    }

    
    public function calcularTotal()
    {
        $this->load('detalles');
        
        $subtotal = $this->detalles->sum(function($detalle) {
            return $detalle->subtotal;
        });
        
        $porcentajeImpuesto = \App\Models\Configuracion::obtener('porcentaje_impuesto', 19) / 100;
        $impuesto = $subtotal * $porcentajeImpuesto;
        $total = $subtotal + $impuesto - $this->descuento;
        
        $montoPagado = $this->pagos()->sum('monto');
        $montoAdeudado = $total - $montoPagado;
        
        $this->update([
            'subtotal' => $subtotal,
            'impuesto' => $impuesto,
            'total' => $total,
            'monto_pagado' => $montoPagado,
            'monto_adeudado' => max(0, $montoAdeudado),
            'estado' => $montoAdeudado <= 0 ? 'pagada' : ($montoPagado > 0 ? 'parcialmente_pagada' : 'pendiente'),
        ]);
        
        return $this;
    }
}

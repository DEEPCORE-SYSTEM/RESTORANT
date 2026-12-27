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

        $subtotal = round((float) $this->detalles->sum(function ($detalle) {
            return max(0, (float) $detalle->subtotal);
        }), 2);

        $porcentajeImpuesto = (float) \App\Models\Configuracion::obtener('porcentaje_impuesto', 18) / 100;
        $impuesto = round($subtotal * $porcentajeImpuesto, 2);
        $descuento = max(0, (float) $this->descuento);
        $total = max(0, round($subtotal + $impuesto - $descuento, 2));

        $montoPagado = round((float) $this->pagos()->sum('monto'), 2);
        $montoAdeudado = max(0, round($total - $montoPagado, 2));

        $estado = ($total > 0 && $montoAdeudado <= 0)
            ? 'pagada'
            : ($montoPagado > 0 ? 'parcialmente_pagada' : 'pendiente');

        $this->update([
            'subtotal' => $subtotal,
            'impuesto' => $impuesto,
            'total' => $total,
            'monto_pagado' => $montoPagado,
            'monto_adeudado' => $montoAdeudado,
            'estado' => $estado,
        ]);

        return $this;
    }
}

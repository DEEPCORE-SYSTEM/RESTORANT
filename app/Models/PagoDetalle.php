<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PagoDetalle extends Model
{
    protected $table = 'pago_detalles';

    protected $fillable = [
        'pago_id',
        'detalle_pedido_id',
        'cantidad',
        'monto',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'monto' => 'decimal:2',
        ];
    }

    
    public function pago()
    {
        return $this->belongsTo(Pago::class);
    }

    public function detallePedido()
    {
        return $this->belongsTo(DetallePedido::class, 'detalle_pedido_id');
    }
}


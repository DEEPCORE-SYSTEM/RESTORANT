<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleComanda extends Model
{
    protected $table = 'detalle_comanda';

    protected $fillable = [
        'comanda_id',
        'detalle_pedido_id',
        'cantidad',
        'estado',
        'marcado_listo_at',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'marcado_listo_at' => 'datetime',
        ];
    }

    
    public function comanda()
    {
        return $this->belongsTo(Comanda::class);
    }

    public function detallePedido()
    {
        return $this->belongsTo(DetallePedido::class);
    }
}

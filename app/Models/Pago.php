<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    protected $fillable = [
        'pedido_id',
        'cajero_id',
        'turno_caja_id',
        'metodo_pago',
        'monto',
        'referencia',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
        ];
    }

    
    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function cajero()
    {
        return $this->belongsTo(User::class, 'cajero_id');
    }

    public function detalles()
    {
        return $this->hasMany(PagoDetalle::class);
    }

    public function turnoCaja()
    {
        return $this->belongsTo(TurnoCaja::class);
    }
}

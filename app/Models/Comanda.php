<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comanda extends Model
{
    protected $fillable = [
        'pedido_id',
        'numero_comanda',
        'tipo',
        'estado',
        'enviada_at',
        'completada_at',
    ];

    protected function casts(): array
    {
        return [
            'enviada_at' => 'datetime',
            'completada_at' => 'datetime',
        ];
    }

    
    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function detalles()
    {
        return $this->hasMany(DetalleComanda::class);
    }

    
    public function estaCompleta()
    {
        return $this->detalles->every(function($detalle) {
            return $detalle->estado === 'listo';
        });
    }
}

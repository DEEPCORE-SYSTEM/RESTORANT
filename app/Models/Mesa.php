<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mesa extends Model
{
    protected $fillable = [
        'numero',
        'capacidad',
        'estado',
        'ubicacion',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    
    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    public function pedidoActivo()
    {
        return $this->hasOne(Pedido::class)->whereIn('estado', ['borrador', 'en_preparacion', 'lista', 'pendiente_pago', 'parcialmente_pagado']);
    }

    public function getBadgeClassAttribute()
    {
        return match($this->estado) {
            'libre' => 'success',
            'ocupada', 'en_preparacion' => 'warning',
            'lista' => 'info',
            'pagando', 'pendiente_pago' => 'danger',
            'pagada' => 'success',
            'limpieza' => 'secondary',
            'reservada' => 'info',
            default => 'info',
        };
    }

    public function getEstadoFormateadoAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->estado));
    }

    public function puedeLiberarse()
    {
        return $this->pedidoActivo 
            && $this->pedidoActivo->estado === 'borrador'
            && $this->pedidoActivo->detalles->count() > 0;
    }
}

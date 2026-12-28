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
        return $this->hasOne(Pedido::class)
            ->whereIn('estado', Pedido::ESTADOS_ACTIVOS)
            ->latest('id');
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
        return match ($this->estado) {
            'libre' => __('mesas.free'),
            'ocupada' => __('mesas.occupied'),
            'en_preparacion' => __('mesas.in_preparation'),
            'lista' => __('mesas.ready'),
            'pagando' => __('mesas.paying'),
            'limpieza' => __('mesas.cleaning'),
            'reservada' => __('mesas.reserved'),
            default => ucfirst(str_replace('_', ' ', (string) $this->estado)),
        };
    }

    public function puedeLiberarse()
    {
        return $this->pedidoActivo
            && $this->pedidoActivo->estado === 'borrador';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'nombre',
        'razon_social',
        'email',
        'telefono',
        'direccion',
        'estado',
        'condicion',
        'ubigeo',
        'distrito',
        'provincia',
        'departamento',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    
    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    
    public function getNombreCompletoAttribute()
    {
        if ($this->razon_social) {
            return $this->razon_social;
        }
        return $this->nombre ?? 'Sin nombre';
    }

    
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}

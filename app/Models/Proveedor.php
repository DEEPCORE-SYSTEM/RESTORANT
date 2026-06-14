<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'nombre',
        'razon_social',
        'email',
        'telefono',
        'direccion',
        'contacto',
        'observaciones',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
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

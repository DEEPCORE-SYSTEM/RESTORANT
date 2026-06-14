<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $fillable = [
        'nombre',
        'descripcion',
        'orden',
        'activa',
        'tipo',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    
    public function productos()
    {
        return $this->hasMany(Producto::class);
    }
}

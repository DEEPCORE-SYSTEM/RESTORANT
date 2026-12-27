<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventario extends Model
{
    protected $table = 'inventario';

    protected $fillable = [
        'producto_id',
        'stock_actual',
        'stock_minimo',
        'unidad_medida',
    ];

    protected function casts(): array
    {
        return [
            'stock_actual' => 'decimal:2',
            'stock_minimo' => 'decimal:2',
        ];
    }

    
    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    
    public function tieneBajoStock()
    {
        return $this->stock_actual <= $this->stock_minimo;
    }
}

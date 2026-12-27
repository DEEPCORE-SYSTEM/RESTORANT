<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = [
        'categoria_id',
        'area_produccion',
        'nombre',
        'descripcion',
        'precio',
        'imagen',
        'disponible',
        'tiempo_preparacion',
        'activo',
        'es_para_venta',
        'controlar_stock',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'tiempo_preparacion' => 'integer',
            'disponible' => 'boolean',
            'activo' => 'boolean',
            'es_para_venta' => 'boolean',
            'controlar_stock' => 'boolean',
        ];
    }

    
    public function estaHabilitadoParaVenta(): bool
    {
        return (bool) $this->activo && (bool) $this->es_para_venta;
    }

    
    public function requiereControlDeStockEnVenta(): bool
    {
        return (bool) $this->controlar_stock;
    }

    
    public function permiteVentaSinStock(): bool
    {
        return ! $this->requiereControlDeStockEnVenta();
    }

    
    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function detallesPedido()
    {
        return $this->hasMany(DetallePedido::class);
    }

    public function inventario()
    {
        return $this->hasOne(Inventario::class);
    }

    public function movimientosInventario()
    {
        return $this->hasMany(MovimientoInventario::class);
    }
}

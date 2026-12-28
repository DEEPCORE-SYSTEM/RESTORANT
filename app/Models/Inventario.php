<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventario extends Model
{
    protected $table = 'inventario';

    protected $fillable = [
        'producto_id',
        'stock_actual',
        'stock_minimo',
        'unidad_medida',
        'unidad_medida_id',
    ];

    protected function casts(): array
    {
        return [
            'stock_actual' => 'float',
            'stock_minimo' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $inventario): void {
            if ($inventario->unidad_medida_id) {
                $unidad = $inventario->relationLoaded('unidadMedida') && $inventario->unidadMedida?->id == $inventario->unidad_medida_id
                    ? $inventario->unidadMedida
                    : UnidadMedida::find($inventario->unidad_medida_id);

                if ($unidad) {
                    $inventario->unidad_medida = $unidad->codigo;
                }
            } elseif ($inventario->unidad_medida) {
                $unidad = UnidadMedida::buscarPorClave($inventario->unidad_medida);
                if ($unidad) {
                    $inventario->unidad_medida_id = $unidad->id;
                    $inventario->unidad_medida = $unidad->codigo;
                }
            }

            if (! $inventario->permiteDecimales()) {
                $inventario->stock_actual = (float) round((float) $inventario->stock_actual);
                $inventario->stock_minimo = (float) round((float) $inventario->stock_minimo);
            }
        });
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function unidadMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }

    public function resolverUnidad(): ?UnidadMedida
    {
        if ($this->relationLoaded('unidadMedida') && $this->unidadMedida) {
            return $this->unidadMedida;
        }

        if ($this->unidad_medida_id) {
            return $this->unidadMedida()->first();
        }

        return UnidadMedida::buscarPorClave($this->unidad_medida);
    }

    public function permiteDecimales(): bool
    {
        $unidad = $this->resolverUnidad();
        if ($unidad) {
            return (bool) $unidad->permite_decimales;
        }

        $clave = mb_strtolower(trim((string) $this->unidad_medida));

        return ! in_array($clave, ['', 'unidad', 'und', 'pieza', 'pza', 'caja', 'paquete', 'botella'], true);
    }

    public function decimalesPermitidos(): int
    {
        $unidad = $this->resolverUnidad();
        if ($unidad) {
            return $unidad->decimalesEfectivos();
        }

        return $this->permiteDecimales() ? 2 : 0;
    }

    public function pasoInput(): string
    {
        $unidad = $this->resolverUnidad();
        if ($unidad) {
            return $unidad->pasoInput();
        }

        return $this->permiteDecimales() ? '0.01' : '1';
    }

    public function formatearCantidad(float|int|string|null $valor): string
    {
        $unidad = $this->resolverUnidad();
        if ($unidad) {
            return $unidad->formatearCantidad($valor);
        }

        $numero = (float) ($valor ?? 0);

        return $this->permiteDecimales()
            ? number_format($numero, 2, '.', '')
            : (string) (int) round($numero);
    }

    public function getStockActualFormateadoAttribute(): string
    {
        return $this->formatearCantidad($this->stock_actual);
    }

    public function getStockMinimoFormateadoAttribute(): string
    {
        return $this->formatearCantidad($this->stock_minimo);
    }

    public function getUnidadEtiquetaAttribute(): string
    {
        $unidad = $this->resolverUnidad();
        if ($unidad) {
            return $unidad->etiqueta();
        }

        return (string) ($this->unidad_medida ?: 'und');
    }

    public function tieneBajoStock(): bool
    {
        return $this->stock_actual <= $this->stock_minimo;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadMedida extends Model
{
    protected $table = 'unidades_medida';

    protected $fillable = [
        'codigo',
        'nombre',
        'abreviatura',
        'permite_decimales',
        'decimales',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'permite_decimales' => 'boolean',
            'decimales' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function inventarios(): HasMany
    {
        return $this->hasMany(Inventario::class, 'unidad_medida_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    public function decimalesEfectivos(): int
    {
        if (! $this->permite_decimales) {
            return 0;
        }

        return max(1, min(3, (int) ($this->decimales ?: 2)));
    }

    public function pasoInput(): string
    {
        if (! $this->permite_decimales) {
            return '1';
        }

        return match ($this->decimalesEfectivos()) {
            1 => '0.1',
            3 => '0.001',
            default => '0.01',
        };
    }

    public function formatearCantidad(float|int|string|null $valor): string
    {
        $numero = (float) ($valor ?? 0);

        if (! $this->permite_decimales) {
            return (string) (int) round($numero);
        }

        $dec = $this->decimalesEfectivos();
        $formateado = number_format($numero, $dec, '.', '');

        // Si es exacto con decimales configurados, mostrar limpio sin ceros de más innecesarios?
        // Conservamos los decimales configurados cuando hay parte fraccionaria, o entero limpio si es .00/.000
        if (abs($numero - round($numero)) < 0.00001) {
            return number_format($numero, $dec, '.', '');
        }

        return $formateado;
    }

    public function etiqueta(): string
    {
        return $this->abreviatura ?: $this->codigo;
    }

    public static function buscarPorClave(?string $clave): ?self
    {
        if ($clave === null || trim($clave) === '') {
            return null;
        }

        $limpia = mb_strtolower(trim($clave));

        return self::query()
            ->whereRaw('LOWER(codigo) = ?', [$limpia])
            ->orWhereRaw('LOWER(abreviatura) = ?', [$limpia])
            ->orWhereRaw('LOWER(nombre) = ?', [$limpia])
            ->first();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TurnoCaja extends Model
{
    use HasFactory;

    protected $table = 'turnos_caja';

    protected $fillable = [
        'cajero_id',
        'monto_apertura',
        'monto_cierre',
        'monto_esperado',
        'diferencia',
        'fecha_apertura',
        'fecha_cierre',
        'estado',
        'observaciones_apertura',
        'observaciones_cierre',
        'billetes_apertura',
    ];

    protected function casts(): array
    {
        return [
            'monto_apertura' => 'decimal:2',
            'monto_cierre' => 'decimal:2',
            'monto_esperado' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'fecha_apertura' => 'datetime',
            'fecha_cierre' => 'datetime',
            'billetes_apertura' => 'array',
        ];
    }

    public function cajero()
    {
        return $this->belongsTo(User::class, 'cajero_id');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'turno_caja_id');
    }

    public function gastos()
    {
        return $this->hasMany(Gasto::class, 'turno_caja_id');
    }

    
    public static function getTurnoAbierto($cajeroId = null)
    {
        $cajeroId = $cajeroId ?? auth()->id();
        if ($cajeroId === null) {
            return null;
        }

        return static::where('cajero_id', $cajeroId)
            ->where('estado', 'abierta')
            ->first();
    }

    
    public static function hayCajaAbierta()
    {
        return static::where('estado', 'abierta')->exists();
    }

    
    public static function getCualquierCajaAbierta()
    {
        return static::where('estado', 'abierta')->first();
    }

    public function calcularEfectivoEsperado(): float
    {
        $totalEfectivo = (float) $this->pagos()->where('metodo_pago', 'efectivo')->sum('monto');
        $totalGastos = (float) $this->gastos()->sum('monto');

        return round((float) $this->monto_apertura + $totalEfectivo - $totalGastos, 2);
    }

    public function calcularMontoEsperado()
    {
        $totalPagos = (float) $this->pagos()->sum('monto');
        $totalGastos = (float) $this->gastos()->sum('monto');
        $this->monto_esperado = round((float) $this->monto_apertura + $totalPagos - $totalGastos, 2);
        return $this->monto_esperado;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    use HasFactory;

    protected $fillable = [
        'turno_caja_id',
        'usuario_id',
        'monto',
        'descripcion',
        'categoria',
        'fecha',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    
    public function turnoCaja()
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_caja_id');
    }

    
    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}

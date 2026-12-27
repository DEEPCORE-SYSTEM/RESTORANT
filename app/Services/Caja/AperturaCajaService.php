<?php

namespace App\Services\Caja;

use App\Models\TurnoCaja;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Events\CajaAbierta;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AperturaCajaService
{
    public function __construct(
        private AuditoriaService $auditoriaService
    ) {}

    
    public function abrir(array $data): TurnoCaja
    {
        $cajeroId = Auth::id();

        $turnoCaja = DB::transaction(function () use ($data, $cajeroId) {
            // Bloquear la fila del cajero para serializar aperturas incluso cuando no existe turno previo.
            User::whereKey($cajeroId)->lockForUpdate()->firstOrFail();

            $cajaExistente = TurnoCaja::where('cajero_id', $cajeroId)
                ->where('estado', 'abierta')
                ->lockForUpdate()
                ->first();

            if ($cajaExistente) {
                throw new \RuntimeException('Ya tiene una caja abierta. Cierre la caja actual antes de abrir una nueva.');
            }

            $billetesApertura = $this->procesarBilletes($data['billetes'] ?? []);

            $turnoCaja = TurnoCaja::create([
                'cajero_id' => $cajeroId,
                'monto_apertura' => $data['monto_apertura'],
                'observaciones_apertura' => $data['observaciones_apertura'] ?? null,
                'billetes_apertura' => $billetesApertura,
                'estado' => 'abierta',
                'fecha_apertura' => now(),
            ]);

            $this->auditoriaService->registrar(
                'abrir_caja',
                'turnos_caja',
                $turnoCaja->id,
                "Caja abierta con monto inicial de {$data['monto_apertura']} por " . Auth::user()->name
            );

            return $turnoCaja;
        }, 3);

        event(new CajaAbierta($turnoCaja));

        return $turnoCaja;
    }

    
    private function procesarBilletes(array $billetesData): ?array
    {
        if (empty($billetesData) || !is_array($billetesData)) {
            return null;
        }

        $billetes = [];
        
        foreach ($billetesData as $denominacion => $cantidad) {
            if (is_array($cantidad)) {
                continue;
            }
            
            if (is_numeric($cantidad) && $cantidad > 0) {
                $billetes[$denominacion] = (int) $cantidad;
            }
        }
        
        if (isset($billetesData['monedas']) && is_array($billetesData['monedas'])) {
            $monedas = [];
            foreach ($billetesData['monedas'] as $denominacion => $cantidad) {
                if (is_numeric($cantidad) && $cantidad > 0) {
                    $monedas[$denominacion] = (int) $cantidad;
                }
            }
            if (!empty($monedas)) {
                $billetes['monedas'] = $monedas;
            }
        }
        
        return !empty($billetes) ? $billetes : null;
    }
}


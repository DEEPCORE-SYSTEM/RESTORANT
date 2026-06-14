<?php

namespace App\Services\Mesa;

use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MesaAperturaService
{
    public function abrir(Mesa $mesa): array
    {
        if (!TurnoCaja::hayCajaAbierta()) {
            throw new \InvalidArgumentException('No se puede abrir una mesa. Debe abrir la caja primero.');
        }

        $mesa->load('pedidoActivo.usuario');

        $pedidoActivo = $mesa->pedidoActivo;

        if ($pedidoActivo) {
            if ($pedidoActivo->user_id === Auth::id()) {
                return [
                    'pedido' => $pedidoActivo,
                    'mensaje' => 'Ya tiene un pedido activo en esta mesa',
                    'ya_existe' => true,
                ];
            }

            $meseroNombre = $pedidoActivo->usuario->name ?? 'otro mesero';
            throw new \InvalidArgumentException("La mesa está ocupada por {$meseroNombre}. No puede abrir esta mesa.");
        }

        if ($mesa->estado !== 'libre') {
            if ($pedidoActivo && $pedidoActivo->user_id !== Auth::id()) {
                $meseroNombre = $pedidoActivo->usuario->name ?? 'otro mesero';
                throw new \InvalidArgumentException("La mesa está ocupada por {$meseroNombre}. No puede abrir esta mesa.");
            }
        }

        $pedido = DB::transaction(function () use ($mesa) {
            $pedido = Pedido::create([
                'mesa_id' => $mesa->id,
                'user_id' => Auth::id(),
                'estado' => 'borrador',
                'subtotal' => 0,
                'impuesto' => 0,
                'descuento' => 0,
                'total' => 0,
            ]);

            AuditoriaService::registrar(
                'abrir_mesa',
                'mesas',
                $mesa->id,
                "Mesa {$mesa->numero} abierta por " . Auth::user()->name
            );

            return $pedido;
        });

        return [
            'pedido' => $pedido,
            'mensaje' => 'Mesa abierta correctamente',
            'ya_existe' => false,
        ];
    }
}

<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\PagoCompra;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompraPagoService
{
    
    public function registrarPago(Compra $compra, array $payload): PagoCompra
    {
        return DB::transaction(function () use ($compra, $payload) {
            // Bloquear Compra y revalidar el saldo pendiente dentro de la transacción.
            $locked = Compra::whereKey($compra->id)->lockForUpdate()->firstOrFail();

            $this->validarMontoPago($locked, (float) $payload['monto']);

            $pago = PagoCompra::create([
                'compra_id' => $locked->id,
                'usuario_id' => Auth::id(),
                'monto' => $payload['monto'],
                'fecha_pago' => $payload['fecha_pago'],
                'metodo_pago' => $payload['metodo_pago'],
                'observaciones' => $payload['observaciones'] ?? null,
            ]);

            $locked->calcularTotal();

            AuditoriaService::registrar(
                'agregar_pago_compra',
                'compras',
                $locked->id,
                "Pago de {$payload['monto']} agregado a compra #{$locked->id}"
            );

            return $pago;
        }, 3);
    }
    public function validarMontoPago(Compra $compra, float $monto): void
    {
        if ($monto <= 0) {
            throw new \InvalidArgumentException('El monto del pago debe ser mayor a 0.');
        }

        $saldo = (float) $compra->monto_adeudado;
        if ($monto > $saldo + 0.01) {
            throw new \InvalidArgumentException('El monto del pago excede el saldo pendiente de la compra.');
        }
    }
    public function obtenerSaldoPendiente(Compra $compra): float
    {
        return (float) $compra->monto_adeudado;
    }
}


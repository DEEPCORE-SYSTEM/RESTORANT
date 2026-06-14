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
        DB::beginTransaction();
        try {
            $pago = PagoCompra::create([
                'compra_id' => $compra->id,
                'usuario_id' => Auth::id(),
                'monto' => $payload['monto'],
                'fecha_pago' => $payload['fecha_pago'],
                'metodo_pago' => $payload['metodo_pago'],
                'observaciones' => $payload['observaciones'] ?? null,
            ]);
            $compra->calcularTotal();

            AuditoriaService::registrar(
                'agregar_pago_compra',
                'compras',
                $compra->id,
                "Pago de {$payload['monto']} agregado a compra #{$compra->id}"
            );

            DB::commit();
            return $pago;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    public function validarMontoPago(Compra $compra, float $monto): void
    {
    }
    public function obtenerSaldoPendiente(Compra $compra): float
    {
        return (float) $compra->monto_adeudado;
    }
}


<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcesarCuentaSeparadaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo cajeros, supervisores y administradores pueden procesar cuentas separadas
        return auth()->check() && (auth()->user()->isCajero() || auth()->user()->isSupervisor() || auth()->user()->isAdministrador());
    }

    public function rules(): array
    {
        return [
            'cuenta_index' => 'required|integer',
            'tipo_documento' => 'required|in:boleta,factura',
            'cliente_id' => 'required_if:tipo_documento,factura|exists:clientes,id',
            'detalle_ids' => 'required|array|min:1',
            'detalle_ids.*' => 'exists:detalle_pedido,id',
            'pagos' => 'required|array|min:1',
            'pagos.*.metodo_pago' => 'required|in:efectivo,tarjeta_credito,tarjeta_debito,transferencia,yape,plin,bcp,interbank,otro',
            'pagos.*.monto' => 'required|numeric',
        ];
    }
}


<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcesarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && (
            auth()->user()->can('procesar pagos')
            || auth()->user()->isCajero()
            || auth()->user()->isSupervisor()
            || auth()->user()->isAdministrador()
        );
    }

    public function rules(): array
    {
        if ($this->has('pagos') && is_array($this->pagos)) {
            return [
                'pagos' => 'required|array|min:1',
                'pagos.*.metodo_pago' => 'required|in:efectivo,tarjeta_credito,tarjeta_debito,transferencia,yape,plin,bcp,interbank,otro',
                'pagos.*.monto' => 'required|numeric|min:0.01',
                'pagos.*.observaciones' => 'nullable|string|max:500',
                'tipo_documento' => 'nullable|in:boleta,factura,nota_venta',
                'cliente_id' => 'nullable|exists:clientes,id',
            ];
        }

        return [
            'metodo_pago' => 'required|in:efectivo,tarjeta_credito,tarjeta_debito,transferencia,yape,plin,bcp,interbank,otro',
            'monto' => 'required|numeric|min:0.01',
            'observaciones' => 'nullable|string|max:500',
            'tipo_documento' => 'nullable|in:boleta,factura,nota_venta',
            'cliente_id' => 'nullable|exists:clientes,id',
        ];
    }
}


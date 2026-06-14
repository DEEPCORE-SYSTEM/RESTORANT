<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcesarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->has('pagos') && is_array($this->pagos)) {
            return [
                'pagos' => 'required|array|min:1',
                'pagos.*.metodo_pago' => 'required|in:efectivo,tarjeta_credito,tarjeta_debito,transferencia,yape,plin,bcp,interbank,otro',
                'pagos.*.monto' => 'required|numeric',
                'pagos.*.observaciones' => 'nullable|string',
                'tipo_documento' => 'nullable|in:boleta,factura,nota_venta',
                'cliente_id' => 'nullable|exists:clientes,id',
            ];
        }

        return [
            'metodo_pago' => 'required|in:efectivo,tarjeta_credito,tarjeta_debito,transferencia,yape,plin,bcp,interbank,otro',
            'monto' => 'required|numeric',
            'observaciones' => 'nullable|string',
            'tipo_documento' => 'nullable|in:boleta,factura,nota_venta',
            'cliente_id' => 'nullable|exists:clientes,id',
        ];
    }
}


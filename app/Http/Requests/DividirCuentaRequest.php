<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DividirCuentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'divisiones' => 'required|array|min:1',
            'divisiones.*.detalle_ids' => 'required|array|min:1',
            'divisiones.*.metodo_pago' => 'required|in:efectivo,tarjeta_credito,tarjeta_debito,transferencia,yape,plin,bcp,interbank,otro',
            'divisiones.*.monto' => 'required|numeric',
            'divisiones.*.observaciones' => 'nullable|string',
        ];
    }
}


<!DOCTYPE html>
<html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>@lang('common.ticket_title'){{ $pedido->id }}</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            @media print {
                body {
                    margin: 0;
                    padding: 0;
                }

                .no-print {
                    display: none !important;
                }

                @page {
                    size: {{ ($tamañoTicket ?? '80mm') === '58mm' ? '58mm auto' : '80mm auto' }};
                    margin: 0;
                }
            }

            body {
                font-family: 'Courier New', monospace;
                font-size: 12px;
                max-width: {{ ($tamañoTicket ?? '80mm') === '58mm' ? '58mm' : '80mm' }};
                margin: 0 auto;
                padding: 10px;
                background: white;
                line-height: 1.4;
            }

            .ticket-header {
                text-align: center;
                border-bottom: 2px dashed #333;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }

            .logo {
                max-width: 100%;
                max-height: 60px;
                margin-bottom: 5px;
            }

            .empresa-nombre {
                font-size: 16px;
                font-weight: bold;
                margin-bottom: 3px;
            }

            .empresa-info {
                font-size: 10px;
                color: #666;
            }

            .ticket-body {
                margin: 15px 0;
            }

            .ticket-section {
                margin-bottom: 15px;
            }

            .section-title {
                font-weight: bold;
                border-bottom: 1px dashed #ccc;
                padding-bottom: 3px;
                margin-bottom: 5px;
                font-size: 11px;
            }

            .item-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 5px;
                font-size: 11px;
            }

            .item-name {
                flex: 1;
                padding-right: 5px;
            }

            .item-quantity {
                width: 30px;
                text-align: center;
            }

            .item-price {
                width: 60px;
                text-align: right;
            }

            .totals {
                border-top: 2px dashed #333;
                padding-top: 10px;
                margin-top: 10px;
            }

            .total-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 5px;
                font-size: 12px;
            }

            .total-row.final {
                font-weight: bold;
                font-size: 14px;
                border-top: 1px solid #333;
                padding-top: 5px;
                margin-top: 5px;
            }

            .pagos-section {
                margin-top: 15px;
                border-top: 1px dashed #ccc;
                padding-top: 10px;
            }

            .pago-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 3px;
                font-size: 11px;
            }

            .ticket-footer {
                text-align: center;
                border-top: 2px dashed #333;
                padding-top: 10px;
                margin-top: 15px;
                font-size: 10px;
                color: #666;
            }

            .actions {
                text-align: center;
                margin-top: 20px;
                padding: 15px;
            }

            .btn {
                display: inline-block;
                padding: 10px 20px;
                margin: 5px;
                background: #007bff;
                color: white;
                text-decoration: none;
                border-radius: 4px;
                cursor: pointer;
                border: none;
                font-size: 14px;
            }

            .btn:hover {
                background: #0056b3;
            }

            .btn-print {
                background: #28a745;
            }

            .btn-print:hover {
                background: #218838;
            }

            .text-center {
                text-align: center;
            }

            .text-right {
                text-align: right;
            }

            .observaciones {
                font-size: 9px;
                color: #666;
                font-style: italic;
                margin-left: 10px;
            }
        </style>
    </head>

    <body>
        <div class="ticket-header">
            @if ($mostrarLogo && $logo)
                <img src="{{ $logo }}" alt="@lang('common.current_logo')" class="logo">
            @endif
            <div class="empresa-nombre">{{ $nombreEmpresa }}</div>
            @if ($ruc)
                <div class="empresa-info">@lang('caja.ruc_label'): {{ $ruc }}</div>
            @endif
            @if ($direccion)
                <div class="empresa-info">{{ $direccion }}</div>
            @endif
            @if ($telefono)
                <div class="empresa-info">@lang('common.phone_label') {{ $telefono }}</div>
            @endif
        </div>

        <div class="ticket-body">
            <div class="ticket-section">
                <div class="section-title">@lang('caja.order_info')</div>
                <div class="item-row">
                    <span>@lang('common.order_number'){{ $pedido->id }}</span>
                    <span>{{ $pedido->created_at->format('d/m/Y H:i') }}</span>
                </div>
                @if ($pedido->mesa)
                    <div class="item-row">
                        <span>@lang('common.table_label')</span>
                        <span>{{ $pedido->mesa->numero }}</span>
                    </div>
                @else
                    <div class="item-row">
                        <span>@lang('caja.type_label')</span>
                        <span>@lang('common.takeout')</span>
                    </div>
                @endif
                @if ($pedido->mesero)
                    <div class="item-row">
                        <span>@lang('caja.waiter'):</span>
                        <span>{{ $pedido->mesero->name }}</span>
                    </div>
                @endif
                @if ($pedido->cliente)
                    <div class="item-row">
                        <span>@lang('common.client_label')</span>
                        <span>{{ $pedido->cliente->nombre_completo }}</span>
                    </div>
                @endif
                @if ($pedido->factura)
                    <div class="item-row">
                        <span>@lang('caja.invoice_label')</span>
                        <span>#{{ $pedido->factura->numero_factura }}</span>
                    </div>
                @endif
                <div class="item-row">
                    <span>@lang('common.document_label')</span>
                    <span>{{ ucfirst($pedido->tipo_documento ?? 'boleta') }}</span>
                </div>
            </div>

            <div class="ticket-section">
                <div class="section-title">@lang('common.product_details')</div>
                @foreach ($pedido->detalles as $detalle)
                    <div class="item-row">
                        <div class="item-name">
                            {{ $detalle->cantidad }}x {{ $detalle->producto->nombre }}
                            @if ($detalle->observaciones)
                                <div class="observaciones">{{ $detalle->observaciones }}</div>
                            @endif
                        </div>
                        <div class="item-price">
                            S/.{{ number_format($detalle->subtotal - $detalle->descuento, 2) }}
                        </div>
                    </div>
                    @if ($detalle->descuento > 0)
                        <div class="item-row" style="margin-left: 10px; color: #666;">
                            <span>@lang('common.line_discount')</span>
                            <span>-S/.{{ number_format($detalle->descuento, 2) }}</span>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="totals">
                <div class="total-row">
                    <span>@lang('common.subtotal'):</span>
                    <span>S/.{{ number_format($pedido->subtotal, 2) }}</span>
                </div>
                @if ($pedido->descuento > 0)
                    <div class="total-row">
                        <span>@lang('common.discount'):</span>
                        <span>-S/.{{ number_format($pedido->descuento, 2) }}</span>
                    </div>
                @endif
                @if ($pedido->impuesto > 0)
                    <div class="total-row">
                        <span>@lang('common.tax_percentage', ['percentage' => $porcentajeImpuesto ?? 19])</span>
                        <span>S/.{{ number_format($pedido->impuesto, 2) }}</span>
                    </div>
                @endif
                <div class="total-row final">
                    <span>@lang('common.total_uppercase'):</span>
                    <span>S/.{{ number_format($pedido->total, 2) }}</span>
                </div>
            </div>

            @if ($pedido->tiene_pagos ?? $pedido->pagos->count() > 0)
                <div class="pagos-section">
                    <div class="section-title">@lang('caja.payments_received')</div>
                    @foreach ($pedido->pagos as $pago)
                        <div class="pago-row">
                            <span>{{ ucfirst(str_replace('_', ' ', $pago->metodo_pago)) }}:</span>
                            <span>S/.{{ number_format($pago->monto, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="ticket-footer">
            <div>{{ date('d/m/Y H:i:s') }}</div>
            <div>@lang('common.thanks_visit')</div>
            @if ($pedido->estado === 'pagado')
                <div style="margin-top: 5px; font-weight: bold;">@lang('common.paid_uppercase')</div>
            @endif
        </div>

        <div class="actions no-print">
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> @lang('common.print')
            </button>
            @if ($pedido->mesa)
                <a href="{{ route('caja.index') }}" class="btn">@lang('caja.back_to_cash')</a>
            @else
                <a href="{{ route('caja.venta-para-llevar') }}" class="btn">@lang('common.back_to_sales')</a>
            @endif
        </div>

        <script>
            @if (session('success'))
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 500);
                });
            @endif
        </script>
    </body>

</html>

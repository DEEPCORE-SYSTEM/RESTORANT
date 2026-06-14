<!DOCTYPE html>
<html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>@lang('caja.ticket_separate_account')</title>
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
                    size: {{ $esTicket58mm ?? ($tamañoTicket ?? '80mm') === '58mm' ? '58mm auto' : '80mm auto' }};
                    margin: 0;
                }
            }

            body {
                font-family: 'Courier New', monospace;
                font-size: 12px;
                max-width: {{ $esTicket58mm ?? ($tamañoTicket ?? '80mm') === '58mm' ? '58mm' : '80mm' }};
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

            .item-price {
                width: 60px;
                text-align: right;
            }

            .totals {
                border-top: 2px dashed #333;
                padding-top: 10px;
                margin-top: 15px;
            }

            .total-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 5px;
                font-size: 11px;
            }

            .total-row.final {
                font-weight: bold;
                font-size: 14px;
                border-top: 1px dashed #ccc;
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
            }

            .observaciones {
                font-size: 10px;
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
                <div class="empresa-info">@lang('caja.tel_label') {{ $telefono }}</div>
            @endif
        </div>

        <div class="ticket-body">
            <div class="ticket-section">
                <div class="section-title">@lang('caja.separate_account')</div>
                <div class="item-row">
                    <span>@lang('common.order_number_label'){{ $pedido->id }}</span>
                    <span>{{ $pedido->created_at->format('d/m/Y H:i') }}</span>
                </div>
                @if ($pedido->mesa)
                    <div class="item-row">
                        <span>@lang('common.table_label_colon')</span>
                        <span>{{ $pedido->mesa->numero }}</span>
                    </div>
                @endif
                @if ($clienteCuenta)
                    <div class="item-row">
                        <span>@lang('caja.client_label_colon')</span>
                        <span>{{ $clienteCuenta->nombre_completo }}</span>
                    </div>
                    @if ($clienteCuenta->nit)
                        <div class="item-row">
                            <span>@lang('caja.nit_label')</span>
                            <span>{{ $clienteCuenta->nit }}</span>
                        </div>
                    @endif
                @endif
                @if ($facturaCuenta)
                    <div class="item-row">
                        <span>@lang('caja.invoice_label_colon')</span>
                        <span>#{{ $facturaCuenta->numero_factura }}</span>
                    </div>
                @endif
                <div class="item-row">
                    <span>@lang('common.document_label_colon')</span>
                    <span>{{ ucfirst($tipoDocumento ?? 'boleta') }}</span>
                </div>
            </div>

            <div class="ticket-section">
                <div class="section-title">@lang('caja.product_details_header')</div>
                @foreach ($detallesCuenta as $detalle)
                    <div class="item-row">
                        <div class="item-name">
                            {{ $detalle->cantidad }}x {{ $detalle->producto->nombre }}
                            @if ($detalle->observaciones)
                                <div class="observaciones">{{ $detalle->observaciones }}</div>
                            @endif
                        </div>
                        <div class="item-price">
                            S/.{{ number_format($detalle->subtotal - ($detalle->descuento ?? 0), 2) }}
                        </div>
                    </div>
                    @if ($detalle->descuento > 0)
                        <div class="item-row" style="margin-left: 10px; color: #666;">
                            <span>@lang('common.line_discount_label')</span>
                            <span>-S/.{{ number_format($detalle->descuento, 2) }}</span>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="totals">
                <div class="total-row">
                    <span>@lang('common.subtotal_label')</span>
                    <span>S/.{{ number_format($subtotalCuenta, 2) }}</span>
                </div>
                @if ($descuentoProporcional > 0)
                    <div class="total-row">
                        <span>@lang('common.discount_label')</span>
                        <span>-S/.{{ number_format($descuentoProporcional, 2) }}</span>
                    </div>
                @endif
                @if ($impuestoProporcional > 0)
                    <div class="total-row">
                        <span>@lang('common.tax_label') ({{ $porcentajeImpuesto ?? 19 }}%):</span>
                        <span>S/.{{ number_format($impuestoProporcional, 2) }}</span>
                    </div>
                @endif
                <div class="total-row final">
                    <span>@lang('common.total_uppercase'):</span>
                    <span>S/.{{ number_format($montoCuenta, 2) }}</span>
                </div>
            </div>

            @if (count($pagosCuenta) > 0)
                <div class="pagos-section">
                    <div class="section-title">@lang('caja.payments_received')</div>
                    @foreach ($pagosCuenta as $pago)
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
        </div>
    </body>

</html>

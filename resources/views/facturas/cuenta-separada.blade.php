<!DOCTYPE html>
<html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>@lang('caja.separate_account_type') -
            {{ $tipoDocumento === 'factura' ? $facturaCuenta->numero_factura ?? __('common.not_available') : __('caja.receipt') }}</title>
        <style>
            @page {
                size: A4;
                margin: 15mm;
            }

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

                .documento-container {
                    border: none;
                    box-shadow: none;
                }
            }

            body {
                font-family: 'Arial', 'Helvetica', sans-serif;
                font-size: 10pt;
                line-height: 1.3;
                color: #000;
                background: #fff;
            }

            .documento-container {
                max-width: 210mm;
                margin: 0 auto;
                padding: 10mm;
                background: white;
                border: 3px solid #000;
            }

            /* Encabezado SUNAT */
            .header-sunat {
                border: 2px solid #000;
                padding: 8px;
                margin-bottom: 10px;
                background: #fff;
            }

            .header-sunat-top {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 8px;
            }

            .logo-empresa {
                flex: 0 0 25%;
                text-align: center;
            }

            .logo-empresa img {
                max-width: 100%;
                max-height: 60px;
            }

            .datos-empresa {
                flex: 1;
                padding-left: 15px;
                border-left: 2px solid #000;
            }

            .razon-social {
                font-size: 14pt;
                font-weight: bold;
                text-transform: uppercase;
                margin-bottom: 3px;
                text-align: center;
            }

            .ruc-empresa {
                font-size: 11pt;
                font-weight: bold;
                text-align: center;
                margin-bottom: 2px;
            }

            .direccion-empresa {
                font-size: 9pt;
                text-align: center;
                line-height: 1.2;
            }

            /* Tipo de Comprobante */
            .tipo-comprobante {
                border: 2px solid #000;
                text-align: center;
                padding: 12px;
                margin: 10px 0;
                background: #f0f0f0;
            }

            .tipo-comprobante h1 {
                font-size: 20pt;
                font-weight: bold;
                margin: 0;
                text-transform: uppercase;
                letter-spacing: 1px;
            }

            .serie-numero {
                font-size: 14pt;
                margin-top: 5px;
                font-weight: normal;
            }

            /* Información del Comprobante */
            .info-comprobante {
                border: 2px solid #000;
                padding: 8px;
                margin: 10px 0;
            }

            .info-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
                margin-bottom: 10px;
            }

            .info-section {
                border: 1px solid #666;
                padding: 8px;
                background: #f9f9f9;
            }

            .info-section h3 {
                font-size: 9pt;
                font-weight: bold;
                margin-bottom: 5px;
                text-transform: uppercase;
                border-bottom: 1px solid #000;
                padding-bottom: 3px;
            }

            .info-row {
                display: flex;
                justify-content: space-between;
                padding: 3px 0;
                border-bottom: 1px dotted #666;
                font-size: 9pt;
            }

            .info-row:last-child {
                border-bottom: none;
            }

            .info-label {
                font-weight: bold;
                width: 45%;
            }

            .info-value {
                text-align: right;
                width: 53%;
            }

            /* Tabla de Items */
            .tabla-items {
                width: 100%;
                border-collapse: collapse;
                margin: 10px 0;
                border: 2px solid #000;
                font-size: 9pt;
            }

            .tabla-items thead {
                background: #000;
                color: #fff;
            }

            .tabla-items th {
                padding: 6px 4px;
                text-align: center;
                font-weight: bold;
                border: 1px solid #000;
                font-size: 8pt;
            }

            .tabla-items td {
                padding: 5px 4px;
                border: 1px solid #666;
                vertical-align: top;
            }

            .tabla-items tbody tr:nth-child(even) {
                background: #f9f9f9;
            }

            .col-cantidad {
                width: 8%;
                text-align: center;
            }

            .col-descripcion {
                width: 42%;
                text-align: left;
            }

            .col-precio {
                width: 15%;
                text-align: right;
            }

            .col-descuento {
                width: 15%;
                text-align: right;
            }

            .col-total {
                width: 20%;
                text-align: right;
                font-weight: bold;
            }

            .observaciones-item {
                font-size: 8pt;
                color: #666;
                font-style: italic;
                margin-top: 2px;
            }

            /* Totales */
            .seccion-totales {
                border: 2px solid #000;
                padding: 8px;
                margin: 10px 0;
            }

            .total-line {
                display: flex;
                justify-content: space-between;
                padding: 4px 0;
                font-size: 10pt;
            }

            .total-line.subtotal {
                border-bottom: 1px dotted #666;
            }

            .total-line.descuento {
                border-bottom: 1px dotted #666;
            }

            .total-line.igv {
                border-bottom: 2px solid #000;
                margin-bottom: 5px;
                padding-bottom: 8px;
            }

            .total-line.final {
                font-size: 14pt;
                font-weight: bold;
                border-top: 3px solid #000;
                border-bottom: 3px solid #000;
                padding: 8px 0;
                margin-top: 5px;
            }

            .total-label {
                font-weight: bold;
            }

            .total-amount {
                font-weight: bold;
                text-align: right;
            }

            /* Información Adicional */
            .info-adicional {
                border: 2px solid #000;
                padding: 8px;
                margin: 10px 0;
                font-size: 9pt;
            }

            .info-adicional h3 {
                font-size: 10pt;
                font-weight: bold;
                margin-bottom: 5px;
                text-transform: uppercase;
                border-bottom: 1px solid #000;
                padding-bottom: 3px;
            }

            /* Pagos */
            .seccion-pagos {
                border: 2px solid #000;
                padding: 8px;
                margin: 10px 0;
            }

            .seccion-pagos h3 {
                font-size: 10pt;
                font-weight: bold;
                margin-bottom: 5px;
                text-transform: uppercase;
                border-bottom: 1px solid #000;
                padding-bottom: 3px;
            }

            .pago-line {
                display: flex;
                justify-content: space-between;
                padding: 3px 0;
                font-size: 9pt;
            }

            .pago-line.total {
                font-weight: bold;
                border-top: 1px solid #666;
                padding-top: 5px;
                margin-top: 5px;
            }

            /* Leyenda SUNAT */
            .leyenda-sunat {
                border: 2px solid #000;
                padding: 10px;
                margin: 10px 0;
                text-align: center;
                background: #f9f9f9;
                font-size: 9pt;
                font-style: italic;
            }

            .leyenda-sunat strong {
                font-style: normal;
                font-weight: bold;
            }

            /* Pie de Página */
            .footer {
                margin-top: 15px;
                padding-top: 10px;
                border-top: 2px solid #000;
                text-align: center;
                font-size: 8pt;
                color: #666;
            }

            /* Botones */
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

            @media screen {
                .documento-container {
                    box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
                }
            }
        </style>
    </head>

    <body>
        <div class="documento-container">

            <div class="header-sunat">
                <div class="header-sunat-top">
                    <div class="logo-empresa">
                        @if ($mostrarLogo && $logo)
                            <img src="{{ asset($logo) }}" alt="@lang('common.current_logo')">
                        @endif
                    </div>
                    <div class="datos-empresa">
                        <div class="razon-social">{{ $nombreEmpresa }}</div>
                        <div class="ruc-empresa">@lang('caja.ruc_label'): {{ $ruc ?: '-------------------' }}</div>
                        <div class="direccion-empresa">
                            @if ($direccion)
                                {{ $direccion }}
                            @endif
                            @if ($telefono)
                                <br>@lang('common.phone'): {{ $telefono }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>


            <div class="tipo-comprobante">
                <h1>{{ $tipoDocumento === 'factura' ? __('caja.electronic_invoice') : __('caja.electronic_receipt') }}
                </h1>
                @if ($facturaCuenta)
                    <div class="serie-numero">@lang('caja.document_number_prefix') {{ $facturaCuenta->numero_factura }}</div>
                @else
                    <div class="serie-numero">@lang('caja.separate_account_pedido_prefix'){{ $pedido->id }}</div>
                @endif
            </div>


            <div class="info-comprobante">
                <div class="info-grid">

                    <div class="info-section">
                        <h3>@lang('caja.issuer_data')</h3>
                        <div class="info-row">
                            <span class="info-label">@lang('caja.business_name')</span>
                            <span class="info-value">{{ $nombreEmpresa }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">@lang('caja.ruc')</span>
                            <span class="info-value">{{ $ruc ?: '-------------------' }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">@lang('common.address_label')</span>
                            <span class="info-value">{{ $direccion ?: '-------------------' }}</span>
                        </div>
                    </div>


                    @if ($tipoDocumento === 'factura' && $clienteCuenta)
                        <div class="info-section">
                            <h3>@lang('caja.client_data')</h3>
                            <div class="info-row">
                                <span class="info-label">@lang('caja.business_name')</span>
                                <span class="info-value">{{ $clienteCuenta->nombre_completo }}</span>
                            </div>
                            @if ($clienteCuenta->nit)
                                <div class="info-row">
                                    <span class="info-label">@lang('caja.ruc_nit')</span>
                                    <span class="info-value">{{ $clienteCuenta->nit }}</span>
                                </div>
                            @endif
                            <div class="info-row">
                                <span class="info-label">@lang('common.issue_date_label')</span>
                                <span class="info-value">{{ $pedido->created_at->format('d/m/Y') }}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">@lang('common.issue_time_label')</span>
                                <span class="info-value">{{ $pedido->created_at->format('H:i:s') }}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">@lang('common.currency_label_colon')</span>
                                <span class="info-value">@lang('caja.soles_pen')</span>
                            </div>
                        </div>
                    @else
                        <div class="info-section">
                            <h3>@lang('caja.receipt_info')</h3>
                            <div class="info-row">
                                <span class="info-label">@lang('common.issue_date_label')</span>
                                <span class="info-value">{{ $pedido->created_at->format('d/m/Y') }}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">@lang('common.issue_time_label')</span>
                                <span class="info-value">{{ $pedido->created_at->format('H:i:s') }}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">@lang('common.currency_label_colon')</span>
                                <span class="info-value">@lang('caja.soles_pen')</span>
                            </div>
                        </div>
                    @endif
                </div>


                <div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #666;">
                    <div class="info-row">
                        <span class="info-label">@lang('common.order_number_label')</span>
                        <span class="info-value">{{ $pedido->id }}</span>
                    </div>
                    @if ($pedido->mesa)
                        <div class="info-row">
                            <span class="info-label">@lang('common.table_label_colon')</span>
                            <span class="info-value">{{ $pedido->mesa->numero }}</span>
                        </div>
                    @endif
                    <div class="info-row">
                        <span class="info-label">@lang('caja.type_label_colon')</span>
                        <span class="info-value">@lang('caja.separate_account_type')</span>
                    </div>
                </div>
            </div>


            <table class="tabla-items">
                <thead>
                    <tr>
                        <th class="col-cantidad">@lang('caja.quantity_header')</th>
                        <th class="col-descripcion">@lang('caja.description_header')</th>
                        <th class="col-precio">@lang('caja.unit_price_header')</th>
                        <th class="col-descuento">@lang('caja.discount_header')</th>
                        <th class="col-total">@lang('caja.total_header')</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detallesCuenta as $detalle)
                        <tr>
                            <td class="col-cantidad">{{ $detalle->cantidad }}</td>
                            <td class="col-descripcion">
                                {{ $detalle->producto->nombre }}
                                @if ($detalle->observaciones)
                                    <div class="observaciones-item">{{ $detalle->observaciones }}</div>
                                @endif
                            </td>
                            <td class="col-precio">S/
                                {{ number_format($detalle->precio_unitario ?? $detalle->subtotal / $detalle->cantidad, 2) }}
                            </td>
                            <td class="col-descuento">
                                @if (($detalle->descuento ?? 0) > 0)
                                    -S/ {{ number_format($detalle->descuento, 2) }}
                                @else
                                    S/ 0.00
                                @endif
                            </td>
                            <td class="col-total">S/
                                {{ number_format($detalle->subtotal - ($detalle->descuento ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>


            <div class="seccion-totales">
                <div class="total-line subtotal">
                    <span class="total-label">@lang('common.taxed_operations')</span>
                    <span class="total-amount">S/
                        {{ number_format($subtotalCuenta - $impuestoProporcional, 2) }}</span>
                </div>
                @if ($descuentoProporcional > 0)
                    <div class="total-line descuento">
                        <span class="total-label">@lang('common.discount_label')</span>
                        <span class="total-amount">-S/ {{ number_format($descuentoProporcional, 2) }}</span>
                    </div>
                @endif
                <div class="total-line igv">
                    <span class="total-label">@lang('common.igv')
                        ({{ $porcentajeImpuesto ?? 19 }}%):</span>
                    <span class="total-amount">S/ {{ number_format($impuestoProporcional, 2) }}</span>
                </div>
                <div class="total-line final">
                    <span class="total-label">@lang('caja.total_amount')</span>
                    <span class="total-amount">S/ {{ number_format($montoCuenta, 2) }}</span>
                </div>
            </div>


            <div class="info-adicional">
                <h3>@lang('common.additional_info')</h3>
                <div class="info-row">
                    <span class="info-label">@lang('caja.order_number_label_colon')</span>
                    <span class="info-value">{{ $pedido->id }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">@lang('caja.type_label_colon_simple')</span>
                    <span class="info-value">@lang('caja.separate_account_type')</span>
                </div>
            </div>


            @if (count($pagosCuenta) > 0)
                <div class="seccion-pagos">
                    <h3>@lang('caja.payments_received')</h3>
                    @foreach ($pagosCuenta as $pago)
                        <div class="pago-line">
                            <span>{{ ucfirst(str_replace('_', ' ', $pago->metodo_pago)) }}:</span>
                            <span>S/ {{ number_format($pago->monto, 2) }}</span>
                        </div>
                    @endforeach
                    <div class="pago-line total">
                        <span>@lang('caja.total_paid')</span>
                        <span>S/ {{ number_format(collect($pagosCuenta)->sum('monto'), 2) }}</span>
                    </div>
                </div>
            @endif


            <div class="leyenda-sunat">
                <strong>
                    @if ($tipoDocumento === 'factura')
                        @lang('caja.electronic_invoice_representation')@else@lang('caja.electronic_receipt_representation')
                    @endif
                </strong><br>
                @lang('caja.document_can_be_consulted') <strong>@lang('caja.sunat_website')</strong><br>
                @lang('caja.authorized_by_resolution')
            </div>


            <div class="footer">
                <div>@lang('caja.print_date') {{ date('d/m/Y H:i:s') }}</div>
                <div style="margin-top: 3px;">@lang('caja.thanks_preference')</div>
            </div>
        </div>


        <div class="actions no-print">
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> @lang('caja.print_label')
            </button>
            <a href="{{ route('caja.index') }}" class="btn">@lang('caja.back_to_cash')</a>
        </div>

        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            });
        </script>
    </body>

</html>

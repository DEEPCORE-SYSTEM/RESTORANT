@php
    // --- CONFIGURACIÓN INICIAL Y NORMALIZACIÓN DE DATOS ---

    // 1. Determinar tamaño (Por defecto 80mm si no se especifica)
    $tamaño = $tamañoTicket ?? '80mm';
    $es58mm = $tamaño === '58mm';
    $es80mm = $tamaño === '80mm';
    $esA4 = $tamaño === 'A4';

    // 2. Definir anchos CSS según el papel
    $anchoContenedor = match ($tamaño) {
        '58mm' => '48mm', // 58mm reales - márgenes
        'A4' => '100%',
        default => '74mm', // 80mm reales - márgenes
    };

    // 3. Tamaño de fuente base
    $fontSize = $es58mm ? '10px' : '11px';

    // 4. Datos de la empresa (Valores por defecto para evitar errores)
    $empresa = $nombreEmpresa ?? 'MOKA MOZZA';
    $empresaRuc = $ruc ?? '00000000000';
    $empresaDir = $direccion ?? 'Dirección no registrada';
    $empresaTel = $telefono ?? '';

    // 5. Datos del comprobante
    $serieCorr = isset($serie) && isset($correlativo) ? "$serie-$correlativo" : $numeroDocumento ?? 'F000-0000';
    $fecha = isset($fechaEmision) ? \Carbon\Carbon::parse($fechaEmision)->format('d/m/Y H:i') : date('d/m/Y H:i');

    // 6. Datos Cliente
    $cliNombre = $clienteNombre ?? 'CLIENTES VARIOS';
    $cliDoc = $clienteNit ?? '00000000';
    $cliDir = $clienteDireccion ?? '';

    // 7. Logo para marca de agua (A4 y 80mm)
    $logoUrl = ($esA4 || $es80mm) && isset($logo) && $logo ? asset($logo) : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>@lang('common.print') {{ $serieCorr }}</title>
        <style>
            /* --- RESET CSS --- */
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: {{ $esA4 ? "'Arial', 'Helvetica', sans-serif" : "'Courier New', Courier, monospace" }};
            }

            body {
                background-color: #e0e0e0;
                font-size: {{ $esA4 ? '10pt' : $fontSize }};
                display: flex;
                justify-content: center;
                padding-top: {{ $esA4 ? '0' : '20px' }};
                position: relative;
            }

            /* --- MARCA DE AGUA (LOGO DE FONDO) --- */
            @if ($logoUrl)
                .watermark-logo {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    width: {{ $esA4 ? '600px' : '300px' }};
                    height: {{ $esA4 ? '600px' : '300px' }};
                    background-image: url('{{ $logoUrl }}');
                    background-size: contain;
                    background-repeat: no-repeat;
                    background-position: center;
                    opacity: {{ $esA4 ? '0.20' : '0.18' }};
                    z-index: 0;
                    pointer-events: none;
                }
            @endif

            /* --- CONTENEDOR PRINCIPAL --- */
            .ticket-wrapper {
                background-color: {{ $esA4 ? 'transparent' : '#fff' }};
                width: {{ $anchoContenedor }};
                padding: {{ $esA4 ? '15mm' : ($es58mm ? '2mm' : '4mm') }};
                margin-bottom: 20px;
                box-shadow: {{ $esA4 ? 'none' : '0 4px 8px rgba(0, 0, 0, 0.2)' }};
                position: relative;
                overflow: hidden;

                @if ($esA4)
                    border: 1px solid #ddd;
                    border-radius: 4px;
                @endif
            }

            .ticket-content {
                position: relative;
                z-index: 1;
            }

            /* --- UTILIDADES --- */
            .text-center {
                text-align: center;
            }

            .text-right {
                text-align: right;
            }

            .text-left {
                text-align: left;
            }

            .bold {
                font-weight: bold;
            }

            .uppercase {
                text-transform: uppercase;
            }

            .img-logo {
                max-width: 60%;
                height: auto;
                display: block;
                margin: 0 auto 5px auto;
                filter: grayscale(100%);
                /* Ahorro de tinta */
            }

            /* Líneas separadoras */
            .divider {
                border-top: {{ $esA4 ? '1px solid #ccc' : '1px dashed #000' }};
                margin: {{ $esA4 ? '10px 0' : '5px 0' }};
                width: 100%;
                height: 1px;
            }

            /* --- TABLA DE ITEMS --- */
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: {{ $esA4 ? '15px' : '5px' }};
                margin-bottom: {{ $esA4 ? '15px' : '5px' }};

                @if ($esA4)
                    border: 1px solid #333;
                @endif
            }

            th {
                font-size: {{ $esA4 ? '9pt' : '0.9em' }};
                text-align: left;
                border-bottom: {{ $esA4 ? '1px solid #333' : '1px dashed #000' }};
                padding: {{ $esA4 ? '8px 6px' : '2px 0' }};

                @if ($esA4)
                    background-color: #f5f5f5;
                    font-weight: bold;
                @endif
            }

            td {
                vertical-align: top;
                padding: {{ $esA4 ? '8px 6px' : '2px 0' }};

                @if ($esA4)
                    border-bottom: 1px solid #eee;
                @endif
            }

            @if ($esA4)
                tbody tr:hover {
                    background-color: #fafafa;
                }
            @endif

            /* Columnas adaptativas */
            .col-cant {
                width: {{ $es58mm ? '15%' : '10%' }};
                text-align: center;
            }

            .col-desc {
                width: {{ $es58mm ? '55%' : '50%' }};
            }

            .col-unit {
                width: 20%;
                text-align: right;
            }

            /* Se oculta en 58mm */
            .col-total {
                width: {{ $es58mm ? '30%' : '20%' }};
                text-align: right;
            }

            /* Utilidad para ocultar en 58mm */
            .hide-on-58 {
                display: {{ $es58mm ? 'none' : 'table-cell' }};
            }

            /* --- SECCIÓN TOTALES --- */
            .totales-container {
                margin-top: 5px;
                display: flex;
                flex-direction: column;
                align-items: flex-end;
            }

            .row-total {
                display: flex;
                justify-content: space-between;
                width: 100%;
            }

            .label-total {
                font-weight: bold;
                padding-right: 10px;
            }

            /* --- QR --- */
            .qr-container {
                width: {{ $es58mm ? '70px' : '90px' }};
                height: {{ $es58mm ? '70px' : '90px' }};
                margin: 5px auto;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .qr-container svg,
            .qr-container img {
                width: 100%;
                height: auto;
            }

            /* --- ESTILOS ESPECÍFICOS PARA A4 --- */
            @if ($esA4)
                .header-section {
                    border: 1px solid #333;
                    padding: 10px;
                    margin-bottom: 20px;
                    background: transparent;
                }

                .document-title-box {
                    flex: 0 0 auto;
                    border: 1px solid #333;
                    padding: 8px 12px;
                    background-color: rgba(0, 0, 0, 0.85);
                    min-width: 200px;
                }

                .document-title {
                    text-align: center;
                    font-size: 13pt;
                    font-weight: bold;
                    color: #fff;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    margin: 0;
                    line-height: 1.3;
                }

                .info-section {
                    border: none;
                    padding: 0;
                    margin: 0;
                    background-color: transparent;
                }

                .info-section h3 {
                    font-size: 11pt;
                    font-weight: bold;
                    margin-bottom: 8px;
                    border-bottom: none;
                    padding-bottom: 0;
                    text-transform: uppercase;
                }

                .info-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 2px 0;
                    border-bottom: none;
                }

                .info-row:last-child {
                    border-bottom: none;
                }

                .info-label {
                    font-weight: bold;
                    width: auto;
                    margin-right: 10px;
                }

                .info-value {
                    width: auto;
                    text-align: left;
                    flex: 1;
                }

                .totales-container {
                    border: none;
                    padding: 0;
                    background-color: transparent;
                    display: flex;
                    flex-direction: column;
                    align-items: flex-end;
                    width: 100%;
                    margin-top: 15px;
                }

                .row-total {
                    padding: 3px 0;
                    border-bottom: none;
                    width: auto;
                    display: flex;
                    justify-content: flex-end;
                    gap: 20px;
                    text-align: right;
                }

                .row-total:last-of-type {
                    border-top: 1px solid #333;
                    margin-top: 5px;
                    padding-top: 5px;
                }

                .qr-section {
                    border: 1px solid #666;
                    padding: 15px;
                    margin-top: 15px;
                    background-color: transparent;
                }
            @endif

            /* --- ESTILOS DE IMPRESIÓN --- */
            @media print {
                body {
                    background: none;
                    padding: 0;
                    margin: 0;
                }

                @if ($esA4)
                    body::before {
                        display: block;
                    }
                @endif

                .ticket-wrapper {
                    width: 100%;
                    box-shadow: none;
                    margin: 0;
                    padding: {{ $esA4 ? '10mm' : '0' }};

                    @if ($esA4)
                        border: none;
                        border-radius: 0;
                    @endif
                }

                .no-print {
                    display: none !important;
                }

                @page {
                    margin: {{ $esA4 ? '10mm' : '0' }};
                    size: {{ $esA4 ? 'A4' : 'auto' }};
                }
            }
        </style>
    </head>

    <body>
        <div class="ticket-wrapper">
            @if ($logoUrl)
                <div class="watermark-logo"></div>
            @endif

            <div class="ticket-content">
                @if ($esA4)
                    {{-- DISEÑO PROFESIONAL PARA A4 --}}

                    {{-- 1. HEADER EMPRESA --}}
                    <div class="header-section">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 15px;">
                            <div style="flex: 1; display: flex; align-items: flex-start; gap: 15px;">
                                @if (isset($logo) && $logo)
                                    <div style="flex: 0 0 20%; text-align: center;">
                                        <img src="{{ asset($logo) }}" alt="Logo"
                                            style="max-width: 100%; max-height: 60px;">
                                    </div>
                                @endif
                                <div
                                    style="flex: 1; {{ isset($logo) && $logo ? 'padding-left: 15px; border-left: 1px solid #333;' : '' }}">
                                    <div class="bold" style="font-size: 14pt; text-transform: uppercase;">
                                        {{ $empresa }}
                                    </div>
                                    @if (isset($nombreComercial))
                                        <div style="font-size: 10pt; margin-top: 3px; color: #666;">
                                            {{ $nombreComercial }}
                                        </div>
                                    @endif
                                    <div style="margin-top: 5px;">

                                        <div style="font-size: 9pt; margin-top: 2px;">{{ $empresaDir }}</div>
                                        @if ($empresaTel)
                                            <div style="font-size: 9pt;">@lang('common.phone'): {{ $empresaTel }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="document-title-box">
                                <div class="document-title">
                                    <div class="bold" style="font-size: 16pt;">RUC: {{ $empresaRuc }}</div>
                                    {{ $tipoDocumentoNombre ?? __('facturas.electronic_invoice_upper') }}<br>
                                    <span style="font-size: 14pt; letter-spacing: 1px;">{{ $serieCorr }}</span>
                                </div>
                            </div>
                        </div>
                    </div>



                    {{-- 3. INFORMACIÓN DEL CLIENTE Y DETALLES DE FACTURA --}}
                    <div
                        style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 20px; margin-top: 15px;">
                        {{-- CLIENTE (Izquierda) --}}
                        <div>
                            <div style="font-weight: bold; font-size: 11pt; margin-bottom: 8px;">@lang('facturas.client_upper')</div>
                            <div style="margin-bottom: 4px;">
                                <strong>{{ isset($clienteTipoDoc) && $clienteTipoDoc == '1' ? 'DNI' : 'RUC' }}:</strong>
                                {{ $cliDoc }}
                            </div>
                            <div style="margin-bottom: 4px;">
                                <strong>@lang('clientes.business_name'):</strong> {{ $cliNombre }}
                            </div>
                            @if ($cliDir)
                                <div style="margin-bottom: 4px;">
                                    <strong>@lang('common.address'):</strong> {{ $cliDir }}
                                </div>
                            @endif
                        </div>

                        {{-- DETALLES DE FACTURA (Derecha) --}}
                        <div>
                            <div style="margin-bottom: 4px;">
                                <strong>@lang('facturas.issue_date_upper'):</strong> {{ $fecha }}
                            </div>
                            <div style="margin-bottom: 4px;">
                                <strong>@lang('facturas.currency_upper'):</strong> @lang('facturas.soles_upper')
                            </div>
                            <div style="margin-bottom: 4px;">
                                <strong>@lang('facturas.payment_form_upper'):</strong> @lang('facturas.cash_payment_upper')
                            </div>
                            <div style="margin-bottom: 4px;">
                                <strong>@lang('facturas.due_date_upper'):</strong> -
                            </div>
                            @if (isset($pedido->mesa))
                                <div style="margin-bottom: 4px;">
                                    <strong>@lang('common.table'):</strong> {{ $pedido->mesa->numero ?? '??' }}
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    {{-- DISEÑO SIMPLE PARA TICKETS (58mm y 80mm) --}}

                    {{-- 1. HEADER / LOGO (solo para 58mm, en 80mm está como marca de agua) --}}
                    @if (isset($logo) && $logo && $es58mm)
                        <img src="{{ asset($logo) }}" class="img-logo" alt="Logo">
                    @endif

                    <div class="text-center">
                        <div class="bold" style="font-size: 1.2em;">{{ $empresa }}</div>
                        @if (isset($nombreComercial))
                            <div style="font-size: 0.9em;">{{ $nombreComercial }}</div>
                        @endif
                        <div class="bold">RUC: {{ $empresaRuc }}</div>
                        <div style="font-size: 0.9em;">{{ $empresaDir }}</div>
                        @if ($empresaTel)
                            <div>@lang('facturas.tel_short'): {{ $empresaTel }}</div>
                        @endif
                    </div>

                    <div class="divider"></div>

                    {{-- 2. DATOS DEL DOCUMENTO --}}
                    <div>
                        <div class="text-center bold">{{ $tipoDocumentoNombre ?? __('facturas.electronic_invoice_upper') }}</div>
                        <div class="text-center bold" style="font-size: 1.1em;">{{ $serieCorr }}</div>

                        <div style="margin-top: 4px;">
                            <span class="bold">@lang('common.date'):</span> {{ $fecha }}<br>
                            <span class="bold">@lang('common.client'):</span>
                            {{ \Illuminate\Support\Str::limit($cliNombre, 40) }}<br>
                            <span class="bold">RUC/DNI:</span> {{ $cliDoc }}
                            @if ($cliDir)
                                <br><span class="bold">@lang('facturas.dir_short'):</span> {{ \Illuminate\Support\Str::limit($cliDir, 40) }}
                            @endif
                        </div>

                        @if (isset($pedido->mesa))
                            <div class="text-center bold" style="margin-top: 3px; border: 1px solid #000;">
                                @lang('facturas.table_upper'): {{ $pedido->mesa->numero ?? '??' }}
                            </div>
                        @endif
                    </div>
                @endif



                @if ($esA4)
                    <div class="divider"></div>
                @else
                    <div class="divider"></div>
                @endif

                {{-- 3. TABLA DE PRODUCTOS (Lógica Adaptativa) --}}
                <table>
                    <thead>
                        <tr>
                            @if ($esA4)
                                <th style="width: 5%; text-align: center;">@lang('facturas.col_qty_dot')</th>
                                <th style="width: 5%; text-align: center;">@lang('facturas.col_unit')</th>
                                <th style="width: 6%; text-align: center;">@lang('facturas.col_code')</th>
                                <th style="width: 30%;">@lang('facturas.col_description')</th>
                                <th style="width: 12%; text-align: right;">@lang('facturas.col_unit_val')</th>
                                <th style="width: 12%; text-align: right;">@lang('facturas.col_unit_price')</th>
                                <th style="width: 10%; text-align: right;">IGV</th>
                                <th style="width: 10%; text-align: right;">@lang('facturas.col_total')</th>
                            @else
                                <th class="col-cant">@lang('facturas.col_qty')</th>
                                <th class="col-desc">@lang('facturas.col_description')</th>
                                <th class="col-unit hide-on-58">@lang('facturas.col_unit_price_short')</th>
                                <th class="col-total">@lang('facturas.col_total')</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detalles as $item)
                            @php
                                // Normalización (Soporta Array u Objeto)
                                $obj = is_array($item) ? (object) $item : $item;
                                // Si viene anidado en 'detalle', se extrae
                                $d = isset($obj->detalle) ? $obj->detalle : $obj;

                                // Extracción de valores seguros
                                $cant = $d->cantidad ?? 1;
                                $desc = $d->producto->nombre ?? ($d->descripcion ?? 'Item');
                                $totalItem = $d->subtotal ?? 0;
                                $pUnit = $cant > 0 ? $totalItem / $cant : 0;

                                // Para A4, usar valores del controlador si están disponibles
                                if ($esA4) {
                                    $unidad = is_array($item) ? $item['unidad'] ?? 'NIU' : 'NIU';
                                    $codigo = is_array($item)
                                        ? $item['codigo'] ?? ''
                                        : $d->producto->codigo ??
                                            'P' . str_pad($d->producto_id ?? 0, 4, '0', STR_PAD_LEFT);
                                    // Usar valores del controlador si están disponibles
                                    $valorUnitario = is_array($item)
                                        ? $item['valor_unitario'] ?? $pUnit / 1.18
                                        : $pUnit / 1.18;
                                    $precioUnitario = is_array($item) ? $item['precio_unitario'] ?? $pUnit : $pUnit;
                                    $igvItem = is_array($item)
                                        ? $item['igv_item'] ?? ($totalItem * 0.18) / 1.18
                                        : ($totalItem * 0.18) / 1.18;
                                }
                            @endphp
                            <tr>
                                @if ($esA4)
                                    <td style="text-align: center;">{{ $cant }}</td>
                                    <td style="text-align: center; font-size: 8pt;">{{ $unidad ?? 'NIU' }}</td>
                                    <td style="text-align: center; font-size: 8pt;">{{ $codigo ?? '' }}</td>
                                    <td>
                                        {{ $desc }}
                                        @if (isset($d->observaciones))
                                            <div style="font-size: 7pt; color: #666; font-style: italic;">
                                                {{ $d->observaciones }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-size: 8pt;">S/
                                        {{ number_format($valorUnitario ?? 0, 2) }}</td>
                                    <td style="text-align: right; font-size: 8pt;">S/
                                        {{ number_format($precioUnitario ?? 0, 2) }}</td>
                                    <td style="text-align: right; font-size: 8pt;">S/
                                        {{ number_format($igvItem ?? 0, 2) }}
                                    </td>
                                    <td style="text-align: right; font-weight: bold; font-size: 9pt;">S/
                                        {{ number_format($totalItem, 2) }}</td>
                                @else
                                    <td class="col-cant">{{ $cant }}</td>
                                    <td class="col-desc">
                                        {{ strtoupper(\Illuminate\Support\Str::limit($desc, $es58mm ? 20 : 35)) }}
                                        @if ($es58mm && $cant > 1)
                                            <div style="font-size: 0.8em; color: #555;">x
                                                {{ number_format($pUnit, 2) }}
                                            </div>
                                        @endif
                                        @if (isset($d->observaciones))
                                            <div style="font-size: 0.8em; font-style: italic;">
                                                ({{ $d->observaciones }})
                                            </div>
                                        @endif
                                    </td>
                                    <td class="col-unit hide-on-58">{{ number_format($pUnit, 2) }}</td>
                                    <td class="col-total">{{ number_format($totalItem, 2) }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="divider"></div>

                @if ($esA4)
                    <div class="divider"></div>
                @endif

                {{-- 4. TOTALES --}}
                @php
                    // Asegurar variables numéricas - usar el total de la factura o del pedido
                    $opGravada = $mtoOperGravadas ?? (isset($subtotal) && isset($impuesto) ? $subtotal - $impuesto : 0);
                    $opExonerada = $mtoOperExoneradas ?? 0;
                    $mtoIgv = $mtoIGV ?? ($impuesto ?? 0);

                    // Obtener el total correcto
                    if (isset($total) && $total > 0) {
                        $totalPagar = $total;
                    } elseif (isset($pedido->factura) && $pedido->factura->total > 0) {
                        $totalPagar = $pedido->factura->total;
                    } elseif (isset($pedido->total) && $pedido->total > 0) {
                        $totalPagar = $pedido->total;
                    } else {
                        $totalPagar = ($opGravada ?? 0) + ($mtoIgv ?? 0) + ($opExonerada ?? 0);
                    }

                    $bolsas = $icbper ?? 0;
                @endphp

                @if ($esA4)
                    <div
                        style="display: flex; flex-direction: column; align-items: flex-end; gap: 3px; margin-top: 15px;">
                        <div style="display: flex; gap: 20px; font-size: 10pt;">
                            <strong>@lang('facturas.col_total'):</strong>
                            <span>{{ number_format($totalPagar, 2) }}</span>
                        </div>
                        <div style="display: flex; gap: 20px; font-size: 10pt;">
                            <span>@lang('facturas.op_taxable'):</span>
                            <span>{{ number_format($opGravada, 2) }}</span>
                        </div>
                        <div style="display: flex; gap: 20px; font-size: 10pt;">
                            <span>IGV (18%):</span>
                            <span>{{ number_format($mtoIgv, 2) }}</span>
                        </div>
                        <div style="display: flex; gap: 20px; font-size: 10pt;">
                            <span>@lang('facturas.op_unaffected'):</span>
                            <span>0.00</span>
                        </div>
                        <div style="display: flex; gap: 20px; font-size: 10pt;">
                            <span>@lang('facturas.op_exempt'):</span>
                            <span>{{ number_format($opExonerada, 2) }}</span>
                        </div>
                        <div
                            style="display: flex; gap: 20px; font-size: 11pt; font-weight: bold; margin-top: 8px; padding-top: 8px; border-top: 1px solid #333;">
                            <span>@lang('facturas.total_amount_upper'):</span>
                            <span>{{ number_format($totalPagar, 2) }}</span>
                        </div>
                    </div>
                    <div
                        style="width: 100%; text-align: center; font-size: 11pt; font-weight: bold; margin-top: 10px; padding-top: 10px; border-top: 2px solid #333;">
                        @lang('facturas.amount_in_words_prefix'): {{ $montoEnLetras ?? '' }} @lang('facturas.soles_upper')
                    </div>
                @else
                 <div class="row-total">
                            <strong>@lang('facturas.col_total'):</strong>
                            <span>{{ number_format($totalPagar, 2) }}</span>
                        </div>
                    
                        <div class="row-total">
                            <span class="label-total">@lang('facturas.op_exempt_short'):</span>
                            <span>{{ number_format($opExonerada, 2) }}</span>
                        </div>
                 

                    <div class="row-total">
                        <span class="label-total">@lang('facturas.op_taxable_short'):</span>
                        <span>{{ number_format($opGravada, 2) }}</span>
                    </div>

                    <div class="row-total">
                        <span class="label-total">I.G.V. (18%):</span>
                        <span>{{ number_format($mtoIgv, 2) }}</span>
                    </div>

                   
                        <div class="row-total">
                            <span class="label-total">ICBPER:</span>
                            <span>{{ number_format($bolsas, 2) }}</span>
                        </div>
                

                    <div class="divider"></div>

                    <div class="row-total" style="font-size: 1.2em;">
                        <span class="label-total">@lang('facturas.total_to_pay'):</span>
                        <span class="bold">S/ {{ number_format($totalPagar, 2) }}</span>
                    </div>

                    <div style="width: 100%; text-align: center; font-size: 0.8em; margin-top: 5px;">
                        @lang('facturas.amount_in_words_prefix'): {{ $montoEnLetras ?? '' }}
                    </div>
                @endif
            </div>

            @if ($esA4)
                <div class="divider"></div>
            @else
                <div class="divider"></div>
            @endif

            {{-- 5. QR SUNAT Y PIE --}}
            @if ($esA4)
                <div class="qr-section ">
                    @if (isset($pedido->factura->cufe))
                        <div
                            style="margin-bottom: 10px; padding: 8px; background-color: transparent; border: 1px solid #ccc;">
                            <div style="font-size: 8pt; font-weight: bold; margin-bottom: 3px;">@lang('facturas.hash_code_cufe'):
                            </div>
                            <div style="font-size: 7pt; font-family: 'Courier New', monospace; word-wrap: break-word;">
                                {{ $pedido->factura->cufe }}
                            </div>
                        </div>
                    @endif

                    @if (isset($pedido->factura->qr_code))
                        @php
                            $qrRaw = $pedido->factura->qr_code;
                            $qrDecoded = base64_decode($qrRaw);
                            $esSvg = strpos($qrDecoded, '<svg') !== false;
                        @endphp

                        <div style="text-align: center; margin: 15px 0;">
                            <div
                                style="width: 150px; height: 150px; margin: 0 auto; border: 2px solid #333; padding: 5px; background: {{ $esA4 ? 'transparent' : '#fff' }}; display: flex; align-items: center; justify-content: center; overflow: hidden; box-sizing: border-box;">
                                @if ($esSvg)
                                    @php
                                        // Ajustar el SVG para que quepa en el contenedor
                                        $qrAdjusted = preg_replace('/width="[^"]*"/', 'width="140px"', $qrDecoded);
                                        $qrAdjusted = preg_replace('/height="[^"]*"/', 'height="140px"', $qrAdjusted);
                                    @endphp
                                    <div
                                        style="width: 140px; height: 140px; display: flex; align-items: center; justify-content: center;">
                                        {!! $qrAdjusted !!}
                                    </div>
                                @else
                                    <img src="data:image/png;base64,{{ $qrRaw }}" alt="QR"
                                        style="max-width: 140px; max-height: 140px; width: auto; height: auto; object-fit: contain;">
                                @endif
                            </div>
                        </div>
                    @endif

                    <div
                        style="text-align: center; font-size: 8pt; font-style: italic; margin-top: 15px; padding-top: 10px; border-top: 1px solid #ccc;">
                        <strong>@lang('facturas.printed_rep_invoice')</strong><br>
                        @lang('facturas.can_consult_at'): <strong>www.sunat.gob.pe</strong><br>
                 
                    </div>

                    <div style="text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px solid #ccc;">
                        <div class="bold" style="font-size: 11pt;">@lang('facturas.thank_you')</div>
                        <div style="font-size: 8pt; color: #666; margin-top: 5px;">
                            @lang('facturas.print_date'): {{ date('d/m/Y H:i:s') }}
                        </div>
                    </div>
                </div>
            @else
                <div class="text-center">
                    @if (isset($pedido->factura->qr_code))
                        @php
                            $qrRaw = $pedido->factura->qr_code;
                            $qrDecoded = base64_decode($qrRaw);
                            $esSvg = strpos($qrDecoded, '<svg') !== false;
                        @endphp

                        <div class="qr-container">
                            @if ($esSvg)
                                {!! $qrDecoded !!}
                            @else
                                <img src="data:image/png;base64,{{ $qrRaw }}" alt="QR">
                            @endif
                        </div>
                    @endif

                    @if (isset($pedido->factura->cufe))
                        <div style="font-size: 0.7em; word-wrap: break-word; margin-bottom: 5px;">
                            <strong>Hash:</strong> {{ $pedido->factura->cufe }}
                        </div>
                    @endif

                    <div style="font-size: 0.8em; font-style: italic;">
                        @lang('facturas.printed_rep_short')
                    </div>

                    <div class="bold" style="margin-top: 5px;">@lang('facturas.thank_you')</div>
                    <div style="font-size: 0.8em;">Software: bytahex.com</div>
                </div>
            @endif
        </div>

        </div>

        {{-- Script auto-impresión si se requiere --}}
        <script>
            @if (session('success'))
                window.addEventListener('load', function() {
                    setTimeout(window.print, 500);
                });
            @endif
        </script>
    </body>

</html>

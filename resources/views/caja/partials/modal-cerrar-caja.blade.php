<div class="modal fade" id="modalCerrarCaja" tabindex="-1" role="dialog" aria-labelledby="modalCerrarCajaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalCerrarCajaLabel">
                    <i class="fas fa-lock mr-2"></i>
                    @lang('caja.close_cash')
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="@lang('common.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">

                <div id="alertErrorCerrarCaja" class="alert alert-danger alert-dismissible fade show"
                    style="display: none;" role="alert">
                    <h4 class="alert-heading">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <strong>@lang('common.error')</strong>
                    </h4>
                    <div id="errorMessageCerrarCaja"></div>
                    <button type="button" class="close" data-dismiss="alert" aria-label="@lang('common.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>


                <div id="resumenCerrarCaja" style="display: none;">
                    <div class="card card-info mb-3">
                        <div class="card-header bg-info">
                            <h5 class="card-title text-white mb-0">
                                <i class="fas fa-chart-bar mr-2"></i>
                                @lang('caja.resumen_turno')
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="info-box bg-info">
                                        <span class="info-box-icon"><i class="fas fa-dollar-sign"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">@lang('caja.initial_amount')</span>
                                            <span class="info-box-number" id="montoInicialCerrar">S/.0.00</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box bg-success">
                                        <span class="info-box-icon"><i class="fas fa-chart-line"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">@lang('caja.total_sales')</span>
                                            <span class="info-box-number" id="totalVentasCerrar">S/.0.00</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box bg-warning">
                                        <span class="info-box-icon"><i class="fas fa-receipt"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">@lang('caja.total_orders')</span>
                                            <span class="info-box-number" id="totalPedidosCerrar">0</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box bg-danger">
                                        <span class="info-box-icon"><i class="fas fa-minus-circle"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">@lang('caja.total_expenses')</span>
                                            <span class="info-box-number" id="totalGastosCerrar">S/.0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>


                            <h6 class="mb-3">
                                <i class="fas fa-money-bill-wave mr-2"></i>
                                @lang('caja.sales_by_payment_method')
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm">
                                    <thead>
                                        <tr>
                                            <th>@lang('caja.payment_method')</th>
                                            <th class="text-right">@lang('common.total')</th>
                                        </tr>
                                    </thead>
                                    <tbody id="ventasPorMetodoCerrar">
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-light">
                                            <td><strong>@lang('caja.total_general')</strong></td>
                                            <td class="text-right">
                                                <strong id="totalGeneralVentasCerrar">S/.0.00</strong>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <hr>


                            <h6 class="mb-3">
                                <i class="fas fa-minus-circle mr-2 text-danger"></i>
                                @lang('caja.expenses_shift')
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm">
                                    <thead>
                                        <tr>
                                            <th>@lang('common.date')</th>
                                            <th>@lang('gastos.description')</th>
                                            <th>@lang('gastos.category')</th>
                                            <th class="text-right">@lang('gastos.amount')</th>
                                            <th>@lang('caja.registered_by')</th>
                                        </tr>
                                    </thead>
                                    <tbody id="gastosCerrarCaja">
                                    </tbody>
                                    <tfoot id="totalGastosFooterCerrar" style="display: none;">
                                        <tr class="bg-light">
                                            <td colspan="3"><strong>@lang('caja.total_expenses_label')</strong></td>
                                            <td class="text-right">
                                                <strong class="text-danger"
                                                    id="totalGastosFooterCerrarMonto">S/.0.00</strong>
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="mt-2">
                                <small class="text-muted">
                                    <i class="fas fa-clock mr-1"></i>
                                    <strong>@lang('caja.opening'):</strong> <span id="fechaAperturaCerrar">-</span>
                                </small>
                            </div>
                        </div>
                    </div>


                    <div class="card card-primary">
                        <div class="card-header bg-primary">
                            <h5 class="card-title text-white mb-0">
                                <i class="fas fa-lock mr-2"></i>
                                @lang('caja.confirm_close')
                            </h5>
                        </div>
                        <div class="card-body">
                            <form id="formCerrarCaja" method="POST">
                                @csrf
                                <div class="form-group">
                                    <label for="monto_cierre_modal">
                                        <i class="fas fa-dollar-sign mr-1"></i>
                                        @lang('caja.close_amount')
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">S/.</span>
                                        </div>
                                        <input type="number" step="any" min="0" name="monto_cierre"
                                            id="monto_cierre_modal"
                                            class="form-control form-control-lg @error('monto_cierre') is-invalid @enderror"
                                            required autofocus>
                                    </div>
                                    <small class="form-text">
                                        @lang('caja.expected_amount'): <strong id="montoEsperadoCerrar">S/.0.00</strong>
                                    </small>
                                    <div id="diferencia-muestra-modal" class="mt-2"></div>
                                </div>

                                <div class="form-group">
                                    <label for="observaciones_cierre_modal">
                                        <i class="fas fa-comment mr-1"></i>
                                        @lang('gastos.observations')
                                    </label>
                                    <textarea name="observaciones_cierre" id="observaciones_cierre_modal"
                                        class="form-control @error('observaciones_cierre') is-invalid @enderror" rows="3"
                                        placeholder="@lang('common.close_notes')"></textarea>
                                </div>
                            </form>
                        </div>
                        <div class="card-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                <i class="fas fa-times mr-2"></i>
                                @lang('common.cancel')
                            </button>
                            @can('cerrar caja')
                                <button type="button" class="btn btn-danger btn-lg float-right" id="btnCerrarCaja">
                                    <i class="fas fa-lock mr-2"></i>
                                    @lang('caja.close_cash')
                                </button>
                            @endcan
                        </div>
                    </div>
                </div>


                <div id="loadingCerrarCaja" class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-3x text-muted mb-3"></i>
                    <p class="text-muted">@lang('common.loading_summary')</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            const cerrarCajaRoute = '{{ route('caja.cerrar') }}';
            const resumenCerrarCajaRoute = '{{ route('caja.resumen-cerrar') }}';


            $('#modalCerrarCaja').on('show.bs.modal', function() {
                cargarResumenCerrarCaja();
            });


            $('#modalCerrarCaja').on('hidden.bs.modal', function() {
                $('#formCerrarCaja')[0].reset();
                $('#diferencia-muestra-modal').empty();
                $('#alertErrorCerrarCaja').hide();
                $('#resumenCerrarCaja').hide();
                $('#loadingCerrarCaja').show();
            });


            function cargarResumenCerrarCaja() {
                $('#loadingCerrarCaja').show();
                $('#resumenCerrarCaja').hide();
                $('#alertErrorCerrarCaja').hide();

                $.ajax({
                    url: resumenCerrarCajaRoute,
                    method: 'GET',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    success: function(response) {
                        if (response.success) {
                            renderizarResumenCerrarCaja(response.data);
                            $('#loadingCerrarCaja').hide();
                            $('#resumenCerrarCaja').show();
                        } else {
                            mostrarErrorCerrarCaja(response.message || @json(__('common.error_loading_summary')));
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = @json(__('common.error_loading_summary'));
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.responseJSON && xhr.responseJSON.error) {
                            errorMessage = xhr.responseJSON.error;
                        }
                        mostrarErrorCerrarCaja(errorMessage);
                    }
                });
            }


            function renderizarResumenCerrarCaja(data) {
                $('#montoInicialCerrar').text('S/.' + parseFloat(data.monto_apertura).toFixed(2));
                $('#totalVentasCerrar').text('S/.' + parseFloat(data.total_ventas).toFixed(2));
                $('#totalPedidosCerrar').text(data.total_pedidos);
                $('#totalGastosCerrar').text('S/.' + parseFloat(data.total_gastos || 0).toFixed(2));
                $('#montoEsperadoCerrar').text('S/.' + parseFloat(data.monto_esperado).toFixed(2));
                $('#fechaAperturaCerrar').text(data.fecha_apertura);


                const escapeHtml = (value) => $('<div>').text(value ?? '').html();
                const metodosPagoTrad = {
                    efectivo: @json(__('caja.cash')),
                    tarjeta_credito: @json(__('pedidos.credit_card')),
                    tarjeta_debito: @json(__('pedidos.debit_card')),
                    transferencia: @json(__('caja.transfer')),
                    yape: @json(__('caja.yape')),
                    plin: @json(__('caja.plin')),
                    bcp: @json(__('caja.bcp')),
                    interbank: @json(__('caja.interbank')),
                    otro: @json(__('common.other'))
                };
                const categoriasGastoTrad = {
                    cocina: @json(__('common.kitchen')),
                    limpieza: @json(__('common.cleaning')),
                    servicios: @json(__('common.services')),
                    mantenimiento: @json(__('common.maintenance')),
                    otros: @json(__('common.others'))
                };

                let ventasHtml = '';
                if (data.ventas_por_metodo && data.ventas_por_metodo.length > 0) {
                    data.ventas_por_metodo.forEach(function(venta) {
                        const rawMetodo = String(venta.metodo_pago || '');
                        const metodoLabel = metodosPagoTrad[rawMetodo] || rawMetodo.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                        ventasHtml += `
                        <tr>
                            <td>
                                <i class="fas fa-money-bill-wave mr-2"></i>
                                ${escapeHtml(metodoLabel)}
                            </td>
                            <td class="text-right">
                                <strong>S/.${parseFloat(venta.total).toFixed(2)}</strong>
                            </td>
                        </tr>
                    `;
                    });
                } else {
                    ventasHtml =
                        '<tr><td colspan="2" class="text-center text-muted">' + '@lang('common.no_sales_registered')' + '</td></tr>';
                }
                $('#ventasPorMetodoCerrar').html(ventasHtml);
                $('#totalGeneralVentasCerrar').text('S/.' + parseFloat(data.total_ventas).toFixed(2));


                let gastosHtml = '';
                if (data.gastos && data.gastos.length > 0) {
                    data.gastos.forEach(function(gasto) {
                        const rawCat = String(gasto.categoria || '').toLowerCase();
                        const categoriaTexto = rawCat
                            ? (categoriasGastoTrad[rawCat] || gasto.categoria.charAt(0).toUpperCase() + gasto.categoria.slice(1))
                            : '';
                        gastosHtml += `
                        <tr>
                            <td>${escapeHtml(gasto.fecha)}</td>
                            <td>
                                ${escapeHtml(gasto.descripcion)}
                                ${gasto.observaciones ? '<br><small class="text-muted">' + escapeHtml(gasto.observaciones.substring(0, 50)) + '</small>' : ''}
                            </td>
                            <td>
                                ${categoriaTexto ? '<span class="badge badge-info">' + escapeHtml(categoriaTexto) + '</span>' : '<span class="text-muted">-</span>'}
                            </td>
                            <td class="text-right">
                                <strong class="text-danger">S/.${parseFloat(gasto.monto).toFixed(2)}</strong>
                            </td>
                            <td>${gasto.usuario ? escapeHtml(gasto.usuario.name) : '-'}</td>
                        </tr>
                    `;
                    });
                    $('#totalGastosFooterCerrar').show();
                    $('#totalGastosFooterCerrarMonto').text('S/.' + parseFloat(data.total_gastos || 0).toFixed(2));
                } else {
                    gastosHtml =
                        '<tr><td colspan="5" class="text-center text-muted">' + '@lang('common.no_expenses_in_shift')' + '</td></tr>';
                    $('#totalGastosFooterCerrar').hide();
                }
                $('#gastosCerrarCaja').html(gastosHtml);


                $('#monto_cierre_modal').val(parseFloat(data.monto_esperado).toFixed(2));
                $('#monto_cierre_modal').trigger('input');
            }


            function mostrarErrorCerrarCaja(message) {
                $('#errorMessageCerrarCaja').html(message);
                $('#alertErrorCerrarCaja').show();
                $('#loadingCerrarCaja').hide();
                $('#resumenCerrarCaja').hide();
            }


            $(document).on('input', '#monto_cierre_modal', function() {
                const montoEsperado = parseFloat($('#montoEsperadoCerrar').text().replace('S/.', '')
                    .replace(
                        /,/g, ''));
                const montoCierre = parseFloat($(this).val()) || 0;
                const diferencia = montoCierre - montoEsperado;
                const diferenciaAbs = Math.abs(diferencia);

                let clase = 'text-black';
                let icono = 'fa-check-circle';
                let texto = '@lang('common.exact_match')';
                let alertClass = 'success';

                if (diferencia > 0) {
                    clase = 'text-black';
                    icono = 'fa-arrow-up';
                    texto = `@lang('caja.surplus') S/.${diferenciaAbs.toFixed(2)}`;
                    alertClass = 'warning';
                } else if (diferencia < 0) {
                    clase = 'text-black';
                    icono = 'fa-arrow-down';
                    texto = `@lang('caja.shortage') S/.${diferenciaAbs.toFixed(2)}`;
                    alertClass = 'danger';
                }

                $('#diferencia-muestra-modal').html(`
                <div class="alert alert-${alertClass} mb-0">
                    <i class="fas ${icono} mr-2"></i>
                    <strong>@lang('common.difference_label')</strong> 
                    <span class="${clase}">${texto}</span>
                </div>
            `);
            });


            $(document).on('click', '#btnCerrarCaja', function() {
                const form = $('#formCerrarCaja');
                const formData = form.serialize();
                const btnCerrar = $(this);
                const btnOriginalHtml = btnCerrar.html();

                btnCerrar.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin mr-2"></i>' + '@lang('common.closing')' + ''
                );

                $.ajax({
                    url: cerrarCajaRoute,
                    method: 'POST',
                    data: formData,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    success: function(response) {
                        if (response.success) {

                            alert(response.message || '@lang('common.cash_closed_successfully')');

                            window.location.href = '{{ route('caja.index') }}';
                        } else {
                            mostrarErrorCerrarCaja(response.message ||
                                @json(__('common.error_closing_cash')));
                            btnCerrar.prop('disabled', false).html(btnOriginalHtml);
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = @json(__('common.error_closing_cash'));
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.responseJSON && xhr.responseJSON.error) {
                            errorMessage = xhr.responseJSON.error;
                        } else if (xhr.responseJSON && xhr.responseJSON.errors) {

                            let errorsHtml = '<ul class="mb-0">';
                            $.each(xhr.responseJSON.errors, function(key, value) {
                                errorsHtml += '<li>' + value[0] + '</li>';
                            });
                            errorsHtml += '</ul>';
                            errorMessage = errorsHtml;
                        }
                        mostrarErrorCerrarCaja(errorMessage);
                        btnCerrar.prop('disabled', false).html(btnOriginalHtml);
                    }
                });
            });
        });
    </script>
@endpush

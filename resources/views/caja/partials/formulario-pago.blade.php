{{-- Formulario de Pago --}}
<div class="col-lg-6">
    <div class="card card-success card-outline">
        <div class="card-header bg-success">
            <h3 class="card-title text-white">
                <i class="fas fa-cash-register mr-2"></i>
                @lang('caja.register_payment')
            </h3>
        </div>
        <div class="card-body">
            <form action="{{ route('caja.procesar-pago', $pedido) }}" method="POST" id="formPago">
                @csrf

                <div class="col-md-6 col-12 ml-auto text-md-right mb-2">
                    <label class="font-weight">
                        <i class="fas fa-users mr-1"></i> @lang('caja.account_type')
                    </label>
                    <select class="form-control text-left" id="tipoCuenta">
                        <option value="unica" selected>@lang('common.single_account')</option>
                        <option value="separadas">@lang('caja.separate_accounts')</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">
                        <i class="fas fa-file-invoice mr-1"></i>
                        @lang('caja.document_type') <span class="text-danger">*</span>
                    </label>
                    <div class="btn-group btn-group-toggle d-flex" data-toggle="buttons">
                        <label
                            class="btn btn-outline-primary flex-fill {{ $pedido->tipo_documento === 'boleta' ? 'active' : '' }}">
                            <input type="radio" name="tipo_documento" value="boleta" autocomplete="off"
                                {{ $pedido->tipo_documento === 'boleta' ? 'checked' : '' }} id="tipo_boleta">
                            <i class="fas fa-file-alt mr-1"></i> @lang('caja.receipt')
                        </label>
                        <label
                            class="btn btn-outline-primary flex-fill {{ $pedido->tipo_documento === 'factura' ? 'active' : '' }}">
                            <input type="radio" name="tipo_documento" value="factura" autocomplete="off"
                                {{ $pedido->tipo_documento === 'factura' ? 'checked' : '' }} id="tipo_factura">
                            <i class="fas fa-file-invoice-dollar mr-1"></i> @lang('caja.invoice')
                        </label>
                        <label
                            class="btn btn-outline-primary flex-fill {{ $pedido->tipo_documento === 'nota_venta' ? 'active' : '' }}">
                            <input type="radio" name="tipo_documento" value="nota_venta" autocomplete="off"
                                {{ $pedido->tipo_documento === 'nota_venta' ? 'checked' : '' }} id="tipo_nota_venta">
                            <i class="fas fa-receipt mr-1"></i> @lang('caja.sales_note')
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold" for="cliente_id">
                        <i class="fas fa-user mr-1"></i>
                        @lang('common.client_label')
                        <span id="cliente_requerido" class="text-danger" style="display: none;">*</span>
                        <small class="text-muted font-weight-normal">@lang('caja.optional_for_receipt')</small>
                    </label>
                    <div class="d-flex align-items-start">
                        <select name="cliente_id" id="cliente_id" class="form-control select-fluid"
                            data-placeholder="@lang('caja.search_client_placeholder')">
                            @if ($pedido->cliente)
                                <option value="{{ $pedido->cliente->id }}" selected>
                                    {{ $pedido->cliente->nombre_completo }}
                                    ({{ $pedido->cliente->numero_documento }})
                                </option>
                            @endif
                        </select>
                        <button type="button" class="btn btn-success ml-2" data-toggle="modal"
                            data-target="#modalAgregarCliente" title="@lang('pedidos.new_client')">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div id="cliente_aviso" class="alert alert-warning mt-2 py-2" style="display: none;">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        @lang('caja.recommend_client_for_invoice')
                    </div>
                </div>

                <hr>

                <div id="contenedorPagosUnicos">
                    <div class="form-group">
                        <label class="font-weight-bold">
                            <i class="fas fa-money-bill-wave mr-1"></i>
                            @lang('caja.payment_methods')
                        </label>
                        <div id="listaPagos" class="mb-2">
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary btn-block" id="btnAgregarPago">
                            <i class="fas fa-plus mr-1"></i>
                            @lang('caja.add_payment_method')
                        </button>
                    </div>
                </div>

                <div id="contenedorCuentasSeparadas" style="display: none;">
                    <div class="form-group">
                        <label class="font-weight-bold">
                            <i class="fas fa-list mr-1"></i>
                            @lang('caja.account_division')
                        </label>

                        <div id="contenedorDivisionItems" style="display: none;">
                            <div id="listaCuentasSeparadasItems">
                            </div>
                            <div class="text-center mt-3">
                                <button type="button" class="btn btn-primary btn-flat" id="btnAgregarCuentaItem">
                                    <i class="fas fa-plus mr-2"></i>
                                    @lang('caja.add_separate_account')
                                </button>
                            </div>
                            <div class="card card-warning card-outline mt-3">
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-md-6 border-right">
                                            <small class="d-block text-muted mb-1">@lang('caja.total_order')</small>
                                            <strong
                                                class="h6 text-primary">S/.{{ number_format($pedido->total, 2) }}</strong>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="d-block text-muted mb-1">@lang('caja.total_divided')</small>
                                            <strong class="h6 text-warning"
                                                id="totalDivididoItemsInline">S/.{{ number_format(0, 2) }}</strong>
                                            <span id="mensajeErrorItemsInline" class="text-danger d-none ml-2"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-info card-outline mt-3">
                    <div class="card-header bg-info">
                        <h5 class="card-title text-white mb-0">
                            <i class="fas fa-calculator mr-2"></i>
                            @lang('caja.payment_summary')
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center border-right">
                                <small class="text-muted d-block mb-1">@lang('caja.total_order')</small>
                                <strong class="h6 text-primary">S/.{{ number_format($pedido->total, 2) }}</strong>
                            </div>
                            <div class="col-md-3 text-center border-right">
                                <small class="text-muted d-block mb-1">@lang('mesas.paid')</small>
                                <strong class="h6 text-success"
                                    id="totalPagado">S/.{{ number_format($montoPagado, 2) }}</strong>
                            </div>
                            <div class="col-md-3 text-center border-right">
                                <small class="text-muted d-block mb-1">@lang('caja.new_payments')</small>
                                <strong class="h6 text-info"
                                    id="totalNuevosPagos">S/.{{ number_format(0, 2) }}</strong>
                            </div>
                            <div class="col-md-3 text-center">
                                <small class="text-muted d-block mb-1">@lang('caja.pending')</small>
                                <strong class="h6 text-danger" id="totalPendiente">
                                    S/.{{ number_format($montoPendiente, 2) }}
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3">
                    <button type="submit" class="btn btn-success btn-lg btn-block btn-flat" id="btnPagar">
                        <i class="fas fa-check-circle mr-2"></i>
                        @lang('caja.register_payments')
                    </button>
                </div>
            </form>

            <div class="form-group mb-0 mt-3">
                <a href="{{ route('caja.index') }}" class="btn btn-default btn-block btn-flat">
                    <i class="fas fa-arrow-left mr-2"></i>
                    @lang('caja.back_to_cash')
                </a>
            </div>

            @can('aplicar descuentos')
                <div class="card card-warning collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-tag mr-2"></i>
                            @lang('caja.additional_options_discount')
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body" id="seccionDescuento">
                        <div class="card card-warning card-outline">
                            <div class="card-header bg-warning">
                                <h6 class="card-title text-white mb-0">
                                    <i class="fas fa-tag mr-1"></i>
                                    @lang('caja.general_discount')
                                </h6>
                            </div>
                            <div class="card-body">
                                <form action="{{ route('caja.aplicar-descuento', $pedido) }}" method="POST">
                                    @csrf
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="descuento_monto">
                                            <i class="fas fa-dollar-sign mr-1"></i>
                                            @lang('caja.discount_amount')
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-warning text-white">S/.</span>
                                            </div>
                                            <input type="number" step="any" name="descuento" id="descuento_monto"
                                                class="form-control" value="{{ $pedido->descuento }}" required>
                                        </div>
                                        <small class="form-text text-muted">
                                            <i class="fas fa-info-circle mr-1"></i>
                                            @lang('caja.applies_to_order_total')
                                        </small>
                                    </div>
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="motivo_descuento">
                                            <i class="fas fa-clipboard-list mr-1"></i>
                                            @lang('common.reason') <span class="text-danger">*</span>
                                        </label>
                                        <select name="motivo" id="motivo_descuento" class="form-control" required>
                                            <option value="">@lang('common.select_reason')</option>
                                            <option value="cortesía">@lang('common.courtesy')</option>
                                            <option value="promoción">@lang('common.promotion')</option>
                                            <option value="error_en_cocina">@lang('common.kitchen_error')</option>
                                            <option value="cliente_frecuente">@lang('common.frequent_customer')</option>
                                            <option value="queja">@lang('common.customer_complaint')</option>
                                            <option value="otro">@lang('common.other')</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-warning btn-block btn-flat">
                                        <i class="fas fa-check mr-1"></i>
                                        @lang('common.apply_discount')
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endcan

            @if (($pedido->total_pagos ?? ($pedido->pagos_count ?? $pedido->pagos->count())) > 0)
                <hr>
                <div class="card card-info collapsed-card">
                    <div class="card-header bg-info">
                        <h3 class="card-title text-white">
                            <i class="fas fa-money-check-alt mr-2"></i>
                            @lang('caja.payments_made')
                            <span
                                class="badge badge-light ml-2">{{ $pedido->total_pagos ?? ($pedido->pagos_count ?? $pedido->pagos->count()) }}</span>
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool text-white" data-card-widget="collapse">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body" id="seccionPagosRealizados" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th><i class="fas fa-credit-card mr-1"></i> @lang('caja.method_label')</th>
                                        <th class="text-right"><i class="fas fa-dollar-sign mr-1"></i>
                                            @lang('caja.amount_label_table_header')</th>
                                        <th><i class="fas fa-clock mr-1"></i> @lang('caja.date_label_table_header')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pedido->pagos as $pago)
                                        <tr>
                                            <td>
                                                <span class="badge badge-info">
                                                    {{ ucfirst(str_replace('_', ' ', $pago->metodo_pago)) }}
                                                </span>
                                            </td>
                                            <td class="text-right font-weight-bold">
                                                S/.{{ number_format($pago->monto, 2) }}
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    {{ $pago->created_at->format('d/m/Y H:i') }}
                                                </small>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-light">
                                    <tr>
                                        <th class="text-right">@lang('caja.total_label_colon_table')</th>
                                        <th class="text-right">
                                            <strong class="text-primary">
                                                S/.{{ number_format($pedido->pagos->sum('monto'), 2) }}
                                            </strong>
                                        </th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

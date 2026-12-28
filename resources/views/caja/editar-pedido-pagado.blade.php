@extends('layouts.app')
@section('usesSelect2', '1')

@section('title', __('common.edit_order') . ' #' . $pedido->id)

@push('styles')
    <style>
        .alert-warning-custom {
            background-color: #fff3cd;
            border-color: #ffc107;
            color: #856404;
        }

        .product-card {
            cursor: pointer;
            transition: all 0.2s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }
    </style>
@endpush

@section('content')

    <div class="alert alert-warning-custom alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        <strong>@lang('caja.attention')</strong> @lang('caja.editing_paid_order')
        @lang('caja.all_changes_audited')
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('common.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>


    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle mr-2"></i>
                        @lang('caja.paid_order_info')
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>@lang('caja.id_label_colon')</strong> #{{ $pedido->id }}
                        </div>
                        <div class="col-md-3">
                            <strong>@lang('caja.date_label_colon_strong')</strong> {{ $pedido->created_at->format('d/m/Y H:i') }}
                        </div>
                        <div class="col-md-3">
                            <strong>@lang('common.table_type'):</strong>
                            @if ($pedido->mesa)
                                @lang('common.table') {{ $pedido->mesa->numero }}
                            @else
                                @lang('common.takeout')
                            @endif
                        </div>
                        <div class="col-md-3">
                            <strong>@lang('caja.current_total')</strong>
                            <span class="text-success font-weight-bold">S/.{{ number_format($pedido->total, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-primary">
                    <h3 class="card-title text-white">
                        <i class="fas fa-shopping-cart mr-2"></i>
                        @lang('caja.order_products')
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>@lang('common.product_label')</th>
                                    <th class="text-center">@lang('caja.quantity_short')</th>
                                    <th class="text-right">@lang('caja.price_label')</th>
                                    <th class="text-right">@lang('caja.subtotal_label_table')</th>
                                    <th>@lang('caja.actions_label')</th>
                                </tr>
                            </thead>
                            <tbody id="productosLista">
                                @foreach ($pedido->detalles as $detalle)
                                    <tr data-detalle-id="{{ $detalle->id }}">
                                        <td>
                                            <strong>{{ $detalle->producto->nombre }}</strong>
                                            @if ($detalle->observaciones)
                                                <br><small class="text-muted">{{ $detalle->observaciones }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $detalle->cantidad }}</td>
                                        <td class="text-right">S/.{{ number_format($detalle->precio_unitario, 2) }}</td>
                                        <td class="text-right">
                                            <strong>S/.{{ number_format($detalle->subtotal - $detalle->descuento, 2) }}</strong>
                                        </td>
                                        <td>
                                            @can('corregir pedidos pagados')
                                                <button type="button" class="btn btn-sm btn-danger eliminar-producto-btn"
                                                    data-detalle-id="{{ $detalle->id }}"
                                                    data-producto="{{ $detalle->producto->nombre }}"
                                                    data-subtotal="{{ $detalle->subtotal - $detalle->descuento }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-light">
                                    <th colspan="3" class="text-right">@lang('common.total_uppercase'):</th>
                                    <th class="text-right" id="totalPedido">
                                        S/.{{ number_format($pedido->total, 2) }}
                                    </th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>


        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-success">
                    <h3 class="card-title text-white">
                        <i class="fas fa-plus-circle mr-2"></i>
                        @lang('common.add_product')
                    </h3>
                </div>
                <div class="card-body">
                    <form id="formAgregarProducto" method="POST"
                        action="{{ route('caja.agregar-producto-pedido-pagado', $pedido) }}">
                        @csrf
                        <div class="form-group">
                            <label for="motivo">@lang('common.correction_reason') *</label>
                            <textarea name="motivo" id="motivo" class="form-control" rows="2" required placeholder="@lang('common.add_product_reason')"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="producto_id">@lang('common.product_label') *</label>
                            <select name="producto_id" id="producto_id" class="form-control select2" required>
                                <option value="">@lang('caja.select_product_placeholder')</option>
                                @foreach ($categorias as $categoria)
                                    <optgroup label="{{ $categoria->nombre }}">
                                        @foreach ($categoria->productos as $producto)
                                            <option value="{{ $producto->id }}" data-precio="{{ $producto->precio }}">
                                                {{ $producto->nombre }} - S/.{{ number_format($producto->precio, 2) }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="cantidad">@lang('common.quantity_required')</label>
                            <input type="number" step="any" min="0" name="cantidad" id="cantidad"
                                class="form-control" value="1" required>
                        </div>

                        <div class="form-group">
                            <label for="observaciones_producto">@lang('caja.product_observations_optional')</label>
                            <textarea name="observaciones" id="observaciones_producto" class="form-control" rows="2"
                                placeholder="@lang('caja.product_observations')"></textarea>
                        </div>

                        <button type="submit" class="btn btn-success btn-block">
                            <i class="fas fa-plus mr-1"></i>
                            @lang('common.add_product')
                        </button>
                    </form>
                </div>
            </div>


            <div class="card mt-3">
                <div class="card-header bg-danger">
                    <h3 class="card-title text-white">
                        <i class="fas fa-times-circle mr-2"></i>
                        @lang('caja.cancel_order_complete')
                    </h3>
                </div>
                <div class="card-body">
                    <form id="formAnularPedido" method="POST"
                        action="{{ route('caja.anular-pedido-pagado', $pedido) }}">
                        @csrf
                        <div class="form-group">
                            <label for="motivo_anular">@lang('caja.cancellation_reason') *</label>
                            <textarea name="motivo" id="motivo_anular" class="form-control" rows="3" required
                                placeholder="@lang('caja.cancel_order_reason')"></textarea>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="devolver_dinero"
                                    id="devolver_dinero" value="1" checked>
                                <label class="form-check-label" for="devolver_dinero">
                                    @lang('caja.refund_money_to_client')
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-danger btn-block" id="btnAnularPedido">
                            <i class="fas fa-ban mr-1"></i>
                            @lang('caja.cancel_order_complete')
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="modalEliminarProducto" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title text-white">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        @lang('caja.delete_product_from_order')
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="formEliminarProducto" method="POST">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="detalle_id" id="detalle_id_eliminar">

                        <div class="alert alert-info">
                            <strong>@lang('caja.product_to_delete')</strong> <span id="producto_nombre_eliminar"></span><br>
                            <strong>@lang('caja.amount_to_refund')</strong> S/.<span id="monto_devuelto"></span>
                        </div>

                        <div class="form-group">
                            <label for="motivo_eliminar">@lang('common.deletion_reason') *</label>
                            <textarea name="motivo" id="motivo_eliminar" class="form-control" rows="3" required
                                placeholder="@lang('common.delete_product_reason')"></textarea>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="devolver_dinero"
                                    id="devolver_dinero_eliminar" value="1" checked>
                                <label class="form-check-label" for="devolver_dinero_eliminar">
                                    @lang('caja.refund_money_for_product')
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('caja.cancel_button')</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash mr-1"></i>
                            @lang('common.delete_product')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <a href="{{ url()->previous() }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i>
                @lang('common.back')
            </a>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {

            $('#producto_id').select2({
                placeholder: '@lang('caja.select_product_placeholder')',
                allowClear: true
            });


            $('.eliminar-producto-btn').on('click', function() {
                const detalleId = $(this).data('detalle-id');
                const productoNombre = $(this).data('producto');
                const subtotal = $(this).data('subtotal');

                $('#detalle_id_eliminar').val(detalleId);
                $('#producto_nombre_eliminar').text(productoNombre);
                $('#monto_devuelto').text(parseFloat(subtotal).toFixed(2));


                $('#formEliminarProducto').attr('action',
                    `{{ url('caja/detalle-pedido') }}/${detalleId}/eliminar-producto-pagado`);

                $('#modalEliminarProducto').modal('show');
            });


            $('#formAgregarProducto').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                const formData = new FormData(this);
                const submitButton = form.find('button[type="submit"]');

                submitButton.prop('disabled', true);
                submitButton.html('<i class="fas fa-spinner fa-spin mr-1"></i> Agregando...');

                axios.post(form.attr('action'), formData)
                    .then(response => {
                        if (response.data && response.data.success) {

                            if (window.showToast) {
                                window.showToast(response.data.message ||
                                    '@lang('caja.product_added_successfully')', 'success');
                            }


                            setTimeout(() => {
                                location.reload();
                            }, 1000);
                        }
                    })
                    .catch(error => {
                        console.error('@lang('caja.error_console')', error);
                        const errorMessage = error.response?.data?.message ||
                            error.response?.data?.error ||
                            '@lang('caja.error_adding_product')';
                        if (window.showToast) {
                            window.showToast(errorMessage, 'error');
                        }
                        submitButton.prop('disabled', false);
                        submitButton.html('<i class="fas fa-plus mr-1"></i> @lang('common.add_product')');
                    });
            });


            $('#formAnularPedido').on('submit', function(e) {
                e.preventDefault();

                if (window.customConfirm) {
                    window.customConfirm(
                        '@lang('caja.are_you_sure_cancel_order')'
                    ).then(confirmed => {
                        if (confirmed) {
                            $('#formAnularPedido').off('submit').submit();
                        }
                    });
                } else {
                    if (confirm(
                            '@lang('caja.are_you_sure_cancel_order')'
                        )) {
                        $('#formAnularPedido').off('submit').submit();
                    }
                }
                return false;
            });


            $('#formEliminarProducto').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                const formData = new FormData(this);
                const submitButton = form.find('button[type="submit"]');

                submitButton.prop('disabled', true);
                submitButton.html('<i class="fas fa-spinner fa-spin mr-1"></i> @lang('caja.deleting')');

                axios.post(form.attr('action'), formData)
                    .then(response => {
                        $('#modalEliminarProducto').modal('hide');


                        if (window.showToast) {
                            window.showToast('@lang('caja.product_deleted_successfully')', 'success');
                        }


                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    })
                    .catch(error => {
                        console.error('@lang('caja.error_console')', error);
                        const errorMessage = error.response?.data?.message ||
                            error.response?.data?.error ||
                            '@lang('caja.error_deleting_product')';
                        if (window.showToast) {
                            window.showToast(errorMessage, 'error');
                        }
                        submitButton.prop('disabled', false);
                        submitButton.html('<i class="fas fa-trash mr-1"></i> @lang('common.delete_product')');
                    });
            });
        });
    </script>
@endpush

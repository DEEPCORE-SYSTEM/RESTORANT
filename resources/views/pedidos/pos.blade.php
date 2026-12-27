@extends('layouts.app')
@section('title')
    @lang('menu.pos'){{ $pedido->mesa ? ' - ' . __('common.table') . ' ' . $pedido->mesa->numero : ' - ' . __('common.takeout') }}
@endsection
@section('content')
    <div class="container-fluid">
        <div class="row mb-3 pos-header-row">
            <div class="col-12">
                <div class="card card-primary shadow-sm pos-header-card">
                    <div class="card-body py-2 py-md-3">
                        <div class="row align-items-center pos-header-inner">
                            <div class="col-lg-2 col-md-3 col-6 pos-header-back">
                                <a href="{{ route('mesas.index') }}" class="btn btn-default btn-block"
                                    aria-label="@lang('common.back_to_tables')">
                                    <i class="fas fa-arrow-left mr-2"></i>
                                    @if ($pedido->mesa)
                                        <i class="fas fa-table mr-1"></i>
                                        @lang('common.table') {{ $pedido->mesa->numero }}
                                    @else
                                        <i class="fas fa-shopping-bag mr-1"></i>
                                        @lang('common.takeout')
                                    @endif
                                </a>
                            </div>

                            <div class="col-lg-3 col-md-4 col-sm-6 mb-2 mb-lg-0 d-none d-md-block pos-header-waiter">
                                <div class="info-box mb-0 shadow-sm">
                                    <span class="info-box-icon bg-info elevation-1">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">@lang('caja.waiter')</span>
                                        <span class="info-box-number">{{ $pedido->mesero->name }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-3 col-md-4 col-sm-6 mb-2 mb-lg-0 d-none d-md-block pos-header-date">
                                <div class="info-box mb-0 shadow-sm">
                                    <span class="info-box-icon bg-warning elevation-1">
                                        <i class="fas fa-clock"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">@lang('common.date')</span>
                                        <span class="info-box-number">{{ $pedido->created_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-2 col-md-6 col-3 text-center pos-header-badge">
                                <span class="badge badge-{{ $pedido->badge_class }} badge-lg px-2 px-md-3 py-2">
                                    {{ $pedido->estado_formateado }}
                                </span>
                            </div>

                            <div class="col-lg-2 col-md-6 col-3 text-right pos-header-total">
                                <h3 class="m-0 text-primary font-weight-bold pos-total-text">
                                    S/.{{ number_format($pedido->total, 2) }}
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-8 col-md-7 pos-catalog-col">
                <div class="card shadow-sm pos-catalog-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-utensils mr-2"></i>
                            @lang('menu.title')
                        </h3>
                        <div class="card-tools">
                            <div class="input-group input-group-sm pos-search-wrap">
                                <input type="text" id="searchProduct" class="form-control"
                                    placeholder="@lang('common.search')..." aria-label="@lang('common.search_product')">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-default" aria-label="@lang('common.search')">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="mb-3 pos-categories-bar">
                            <button class="btn btn-sm btn-primary category-filter active js-category-filter"
                                data-category="all" type="button">
                                <i class="fas fa-th mr-1"></i>@lang('common.all')
                            </button>
                            @foreach ($categorias as $categoria)
                                <button class="btn btn-sm btn-outline-primary category-filter js-category-filter"
                                    data-category="{{ $categoria->id }}" type="button">
                                    <i class="fas fa-tag mr-1"></i>{{ $categoria->nombre }}
                                </button>
                            @endforeach
                        </div>

                        <div id="productGrid" class="row">
                            @forelse ($categorias as $categoria)
                                @foreach ($categoria->productos as $producto)
                                    @include(
                                        'pedidos.partials.product-card',
                                        compact('producto', 'categoria'))
                                @endforeach
                            @empty
                                <div class="col-12">
                                    <div class="alert alert-info text-center">
                                        <i class="fas fa-info-circle mr-2"></i>
                                        @lang('productos.no_products_available')
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-5 pos-cart-col" id="posCartCol">
                <div class="card card-primary card-outline shadow-sm sticky-top pos-sticky-cart">
                    <div class="card-header bg-primary d-flex align-items-center justify-content-between">
                        <h3 class="card-title text-white mb-0">
                            <i class="fas fa-shopping-cart mr-2"></i>
                            @lang('caja.order') #{{ $pedido->id }}
                        </h3>
                        <button type="button" class="btn btn-sm btn-link text-white d-md-none p-0 pos-close-cart-btn" id="posCloseMobileCart" aria-label="@lang('common.close')">
                            <i class="fas fa-times fa-lg"></i>
                        </button>
                    </div>

                    <div id="cartPanel" class="card-body p-0 pos-cart-panel">
                        @if ($pedido->tiene_detalles ?? $pedido->detalles->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>@lang('common.product')</th>
                                            <th class="text-center pos-col-qty">@lang('caja.quantity_short')</th>
                                            <th class="text-right pos-col-total">@lang('common.total')</th>
                                            @if ($pedido->estado !== 'pagado')
                                                <th class="text-center pos-col-actions">
                                                    <i class="fas fa-cog"></i>
                                                </th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pedido->detalles as $detalle)
                                            @include(
                                                'pedidos.partials.detalle-item',
                                                compact('detalle', 'pedido'))
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @include('pedidos.partials.cart-summary', compact('pedido'))
                        @else
                            <div class="empty-cart text-center py-5">
                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">@lang('pedidos.empty_cart')</h5>
                                <p class="text-muted">@lang('pedidos.add_products_from_menu')</p>
                            </div>
                        @endif
                    </div>

                    <div class="card-footer bg-white">
                        @if ($pedido->estado === 'pagado')
                            <button type="button" class="btn btn-secondary btn-block btn-lg" disabled>
                                <i class="fas fa-check-circle mr-2"></i>
                                @lang('pedidos.order_paid')
                            </button>
                        @else
                            @can('ver mesas')
                                @if ($hayProductosSinEnviar && ($cocinaActiva || $barraActiva))
                                    <form action="{{ route('pedidos.enviar-cocina', $pedido) }}" method="POST"
                                        id="formEnviarCocina" class="mb-2">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-block btn-lg">
                                            <i class="fas fa-paper-plane mr-2"></i>
                                            @lang('pedidos.send_to_kitchen')
                                            @if (
                                                ($pedido->total_detalles ?? ($pedido->detalles_count ?? $pedido->detalles->count())) !==
                                                    ($totalProductosSinEnviar ?? $productosSinEnviar->count()))
                                                <span class="badge badge-light ml-2">@lang('pedidos.new')</span>
                                            @endif
                                        </button>
                                    </form>
                                @elseif ($sinCocinaNiBarra)
                                    <form action="{{ route('pedidos.enviar-cocina', $pedido) }}" method="POST"
                                        id="formEnviarCocina" class="mb-2">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-block btn-lg">
                                            <i class="fas fa-check-circle mr-2"></i>
                                            @lang('caja.mark_as_ready')
                                        </button>
                                    </form>
                                @endif
                            @endcan

                            @can('ver mesas')
                                @if (in_array($pedido->estado, ['lista', 'en_preparacion']))
                                    <form action="{{ route('pedidos.solicitar-cuenta', $pedido) }}" method="POST"
                                        class="{{ $hayProductosSinEnviar ? 'mb-2' : '' }}">
                                        @csrf
                                        <button type="submit" class="btn btn-warning btn-block btn-lg">
                                            <i class="fas fa-money-bill-wave mr-2"></i>
                                            @lang('pedidos.request_bill')
                                        </button>
                                    </form>
                                @endif

                                @can('procesar pagos')
                                    @if ($pedido->estado !== 'pagado' && !in_array($pedido->estado, ['borrador', 'en_preparacion', 'lista']))
                                        <a href="{{ route('caja.pago', $pedido) }}" class="btn btn-primary btn-block btn-lg">
                                            <i class="fas fa-cash-register mr-2"></i>
                                            @lang('caja.process_payment')
                                        </a>
                                    @endif
                                @endcan
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Floating Cart Bottom Bar for Mobile --}}
    <div id="posMobileCartBar" class="pos-mobile-cart-bar">
        <div class="pos-mobile-cart-bar-info">
            <span class="pos-cart-badge-icon">
                <i class="fas fa-shopping-cart"></i>
                <span class="badge badge-light badge-pill pos-cart-count">
                    {{ $pedido->detalles->sum('cantidad') }}
                </span>
            </span>
            <div class="pos-mobile-cart-text">
                <span class="pos-mobile-cart-label">@lang('caja.order') #{{ $pedido->id }}</span>
                <span class="pos-mobile-cart-total">{{ __('common.currency_symbol') }}{{ number_format($pedido->total, 2) }}</span>
            </div>
        </div>
        <button type="button" class="btn btn-light btn-sm pos-mobile-cart-toggle" id="btnToggleMobileCart">
            <span>@lang('common.view') @lang('caja.order')</span>
            <i class="fas fa-chevron-up ml-1"></i>
        </button>
    </div>
    @can('aplicar descuentos')
        <div class="modal fade" id="modalDescuentoLinea" tabindex="-1" role="dialog"
            aria-labelledby="modalDescuentoLineaLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title text-white" id="modalDescuentoLineaLabel">
                            <i class="fas fa-tag mr-2"></i>
                            @lang('pedidos.apply_line_discount')
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal"
                            aria-label="@lang('common.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formDescuentoLinea" method="POST">
                        @csrf
                        <input type="hidden" id="modalDetalleId" name="detalle_id">
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="modalSubtotal">@lang('pedidos.item_subtotal'):</label>
                                <input type="text" class="form-control" id="modalSubtotal" readonly>
                            </div>

                            <div class="form-group">
                                <label for="modalDescuentoMonto">@lang('caja.discount_amount'):</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">S/.</span>
                                    </div>
                                    <input type="number" step="any" name="descuento" id="modalDescuentoMonto"
                                        class="form-control" required>
                                </div>
                                <small class="form-text text-muted">
                                    @lang('pedidos.maximum'): S/.<span id="maxDescuento"></span>
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="modalMotivoDescuento">@lang('common.reason')</label>
                                <input type="text" name="motivo" id="modalMotivoDescuento" class="form-control"
                                    placeholder="@lang('caja.discount_placeholder')">
                            </div>

                            <div class="alert alert-info mb-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong>@lang('pedidos.subtotal_with_discount'):</strong>
                                    <strong class="h5 mb-0">S/.<span id="subtotalConDescuento"></span></strong>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                <i class="fas fa-times mr-1"></i>
                                @lang('caja.cancel')
                            </button>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-check mr-1"></i>
                                @lang('common.apply_discount')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <div class="modal fade" id="modalAgregarProducto" tabindex="-1" role="dialog"
        aria-labelledby="modalAgregarProductoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white" id="modalAgregarProductoLabel">
                        <i class="fas fa-plus mr-2"></i>
                        @lang('common.add_product')
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal"
                        aria-label="@lang('common.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formAgregarProducto" method="POST">
                    @csrf
                    <input type="hidden" name="producto_id" id="modalProductoId">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="modalProductoNombre">@lang('common.product')</label>
                            <input type="text" class="form-control" id="modalProductoNombre" readonly>
                        </div>

                        <div class="form-group">
                            <label for="modalCantidad">@lang('common.quantity')</label>
                            <input type="number" step="any" min="0" name="cantidad" id="modalCantidad"
                                class="form-control" value="1" required>
                        </div>

                        <div class="form-group mb-0">
                            <label for="modalObservaciones">@lang('caja.observations_label') @lang('common.optional_label')</label>
                            <textarea name="observaciones" id="modalObservaciones" class="form-control" rows="3"
                                placeholder="@lang('caja.observations_placeholder')"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i>
                            @lang('caja.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus mr-1"></i>
                            @lang('pedidos.add_to_order')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
@endsection
@push('scripts')
    <script>
        window.POS_CONFIG = {
            pedidoEstado: '{{ $pedido->estado }}',
            pedidoId: {{ $pedido->id }},
            mesaId: {{ $pedido->mesa_id ?? 'null' }},
            csrfToken: '{{ csrf_token() }}',
            pollInterval: 8000,
            shouldPoll: {{ $pedido->estado !== 'borrador' ? 'true' : 'false' }},
            currencySymbol: '{{ __('common.currency_symbol') }}',
            routes: {
                agregarProducto: '{{ route('pedidos.agregar-producto', $pedido) }}',
                actualizarDetalle: '{{ route('pedidos.actualizar-detalle', ['detalle' => ':id']) }}',
                obtenerDetalle: '{{ route('pedidos.obtener-detalle', ['detalle' => ':id']) }}',
                actualizarCantidad: '{{ route('pedidos.actualizar-cantidad', ['detalle' => ':id']) }}',
                eliminarProducto: '{{ route('pedidos.eliminar-producto', ['detalle' => ':id']) }}',
                estado: '{{ route('pedidos.estado', $pedido) }}'
            },
            lang: {
                writeInSearch: '{{ __('pedidos.write_in_search') }}',
                noProductsFound: '{{ __('pedidos.no_products_found') }}',
                productAddedSuccessfully: '{{ __('caja.product_added_successfully') }}',
                discountAppliedSuccessfully: '{{ __('caja.discount_applied_successfully') }}',
                productDeletedSuccessfully: '{{ __('caja.product_deleted_successfully') }}',
                quantityUpdated: '{{ __('pedidos.quantity_updated') }}',
                deleteProductConfirm: '{{ __('pedidos.delete_product_confirm') }}',
                adding: '{{ __('pedidos.adding') }}',
                applying: '{{ __('pedidos.applying') }}',
                detailUpdatedSuccessfully: '{{ __('caja.detail_updated_successfully') }}',
                operationError: '{{ __('caja.operation_error') }}',
                broadcastUnavailable: '{{ __('caja.broadcast_channel_not_available') }}',
                statusCheckError: '{{ __('caja.error_verifying_status') }}'
            }
        };
    </script>
    @vite('resources/js/pedidos/pos.js')
@endpush

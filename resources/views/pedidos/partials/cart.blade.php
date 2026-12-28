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
    <div class="pos-mobile-total d-md-none">
        <span>@lang('common.total')</span>
        <strong class="pos-mobile-cart-total">{{ __('common.currency_symbol') }}{{ number_format($pedido->total, 2) }}</strong>
    </div>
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
            @elseif ($pedido->detalles->isEmpty())
                <button type="button" class="btn btn-success btn-block d-md-none" disabled>
                    @lang('pedidos.send_to_kitchen')
                </button>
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

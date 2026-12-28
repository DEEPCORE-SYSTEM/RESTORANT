@extends('layouts.app')
@section('usesSelect2', '1')

@section('title')
    @lang('caja.process_payment') - @lang('caja.order') #{{ $pedido->id }}
@endsection

@section('content')
    {{-- Banner de total destacado en móvil --}}
    <div class="col-12 d-md-none mb-3">
        <div class="card bg-primary text-white shadow-sm p-3 text-center border-0">
            <div class="d-flex justify-content-between align-items-center">
                <span class="text-xs text-uppercase opacity-75">
                    <i class="fas fa-receipt mr-1"></i> @lang('caja.order') #{{ $pedido->id }}
                    @if ($pedido->mesa)
                        · @lang('common.table') {{ $pedido->mesa->numero }}
                    @else
                        · @lang('common.takeout')
                    @endif
                </span>
                <span class="badge badge-light px-2 py-1">{{ $pedido->estado_formateado }}</span>
            </div>
            <div class="mt-2">
                <span class="d-block small opacity-75">@lang('common.total') @lang('caja.to_pay')</span>
                <span class="h2 font-weight-bold mb-0">S/.{{ number_format($pedido->total, 2) }}</span>
            </div>
        </div>
    </div>

    <div class="row">
        @include('caja.partials.resumen-pedido')

        @include('caja.partials.formulario-pago')

        @include('caja.partials.modal-dividir-items')

        @include('caja.partials.modal-agregar-cliente')
    </div>
@endsection

@push('scripts')
    @include('caja.partials.scripts-pago')
    <script>
        (function() {
            const currentPedidoId = {{ $pedido->id }};
            const estadoBadges = {
                listo: { cls: 'badge-success', text: @json(__('mesas.ready')) },
                preparando: { cls: 'badge-warning', text: @json(__('caja.preparing')) },
                pendiente: { cls: 'badge-info', text: @json(__('caja.pending')) },
                sin_enviar: { cls: 'badge-secondary', text: 'Borrador' }
            };

            window.addEventListener('app:realtime', (customEvent) => {
                const evento = customEvent.detail?.evento;
                if (!evento || Number(evento.pedido_id) !== currentPedidoId) return;

                const pedido = evento.payload?.pedido;
                if (pedido) {
                    const badgeEl = document.getElementById('pagoPedidoEstadoBadge');
                    if (badgeEl && pedido.estado_formateado) {
                        badgeEl.textContent = pedido.estado_formateado;
                        badgeEl.className = `badge badge-${pedido.badge_class || 'info'} mr-2`;
                    }

                    if (Array.isArray(pedido.detalles)) {
                        pedido.detalles.forEach((det) => {
                            const itemBadge = document.querySelector(`.js-detalle-estado-badge[data-detalle-estado-id="${det.id}"]`);
                            if (itemBadge) {
                                const meta = estadoBadges[det.estado] || { cls: 'badge-secondary', text: det.estado };
                                itemBadge.className = `badge ${meta.cls} badge-sm js-detalle-estado-badge`;
                                itemBadge.textContent = meta.text;
                            }
                        });
                    }
                }

                if (evento.tipo === 'pedido_cancelado') {
                    if (typeof window.showToast === 'function') {
                        window.showToast(@json(__('caja.order_cancelled_returning')), 'error');
                    }
                    window.setTimeout(() => {
                        window.location.href = '{{ route('caja.index') }}';
                    }, 1200);
                    return;
                }

                if (['comanda_generada', 'pedido_actualizado'].includes(evento.tipo)) {
                    const accion = evento.payload?.accion || '';
                    if (['producto_agregado', 'cantidad_actualizada', 'producto_eliminado', 'descuento_aplicado', 'descuento_linea_aplicado', 'comanda_generada'].includes(accion)) {
                        if (typeof window.showToast === 'function') {
                            window.showToast(@json(__('caja.order_updated_refreshing')), 'info');
                        }
                        window.setTimeout(() => window.location.reload(), 900);
                    }
                }
            });
        })();
    </script>
@endpush

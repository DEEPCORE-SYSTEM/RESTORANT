@props(['detalle', 'pedido'])

@php
    $tieneComanda = $detalle->detallesComanda->isNotEmpty();
@endphp

<tr class="cart-item" data-detalle-id="{{ $detalle->id }}">
    <td>
        <span class="pos-thumb d-md-none">
            @if ($detalle->producto->imagen)
                <img src="{{ str_starts_with($detalle->producto->imagen, 'data:') ? $detalle->producto->imagen : asset($detalle->producto->imagen) }}"
                    alt="" loading="lazy" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
            @endif
            <i class="fas fa-utensils" @if ($detalle->producto->imagen) hidden @endif></i>
        </span>
        <div class="font-weight-bold small">
            {{ $detalle->producto->nombre }}
        </div>

        @if ($tieneComanda)
            @php
                $estadoDetItem = $detalle->estado ?: 'pendiente';
                $detBadgeMeta = [
                    'listo' => ['success', 'fa-check-circle', __('mesas.ready')],
                    'preparando' => ['warning', 'fa-fire', __('caja.preparing')],
                    'pendiente' => ['info', 'fa-clock', __('pedidos.sent')],
                ][$estadoDetItem] ?? ['info', 'fa-check', __('pedidos.sent')];
            @endphp
            <span class="badge badge-{{ $detBadgeMeta[0] }} badge-sm mt-1 js-pos-detalle-estado"
                data-pos-detalle-estado="{{ $detalle->id }}">
                <i class="fas {{ $detBadgeMeta[1] }} mr-1"></i>{{ $detBadgeMeta[2] }}
            </span>
        @endif

        <div class="text-muted small">
            {{ __('common.currency_symbol') }}{{ number_format($detalle->precio_unitario, 2) }} c/u
        </div>

        @if ($detalle->observaciones)
            <div class="observaciones-display mt-1">
                <small class="text-info">
                    <i class="fas fa-info-circle"></i>
                    <span class="observaciones-text">{{ $detalle->observaciones }}</span>
                </small>
            </div>
        @endif

        <div class="item-edit-panel mt-2 p-2 bg-light rounded" style="display: none;"
            data-item-edit="{{ $detalle->id }}">
            <div class="form-group mb-2">
                <label class="small font-weight-bold mb-1">@lang('caja.observations_label')</label>
                <textarea class="form-control form-control-sm observaciones-edit" rows="2" placeholder="@lang('caja.observations_placeholder')">{{ $detalle->observaciones }}</textarea>
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-success btn-guardar-item">
                    <i class="fas fa-check"></i> @lang('common.save')
                </button>
                <button type="button" class="btn btn-secondary btn-cancelar-item">
                    <i class="fas fa-times"></i> @lang('caja.cancel')
                </button>
            </div>
        </div>
    </td>

    <td class="text-center align-middle">
        @if ($pedido->estado !== 'pagado' && !$tieneComanda)
            <div class="pos-stepper d-inline-flex align-items-center justify-content-center">
                <button type="button" class="btn btn-outline-secondary btn-sm pos-stepper-btn pos-stepper-minus"
                    data-detalle-id="{{ $detalle->id }}" aria-label="@lang('common.decrease')">−</button>
                <input type="number" step="any" min="0"
                    class="form-control form-control-sm cantidad-input text-center vtl-qty-input mx-1" value="{{ (float) $detalle->cantidad }}"
                    data-detalle-id="{{ $detalle->id }}">
                <button type="button" class="btn btn-outline-secondary btn-sm pos-stepper-btn pos-stepper-plus"
                    data-detalle-id="{{ $detalle->id }}" aria-label="@lang('common.increase')">+</button>
            </div>
        @else
            <span class="badge badge-secondary">{{ $detalle->cantidad }}</span>
        @endif
    </td>

    <td class="text-right font-weight-bold align-middle">
        @if ($detalle->descuento > 0)
            <small class="text-muted d-block text-decoration-line-through">
                {{ __('common.currency_symbol') }}{{ number_format($detalle->subtotal, 2) }}
            </small>
            <span class="text-danger subtotal-display">
                {{ __('common.currency_symbol') }}{{ number_format($detalle->subtotal - $detalle->descuento, 2) }}
            </span>
            <small class="text-danger d-block descuento-display">
                -{{ __('common.currency_symbol') }}{{ number_format($detalle->descuento, 2) }}
            </small>
        @else
            <span class="subtotal-display">
                {{ __('common.currency_symbol') }}{{ number_format($detalle->subtotal, 2) }}
            </span>
        @endif
    </td>

    @if ($pedido->estado !== 'pagado')
        <td class="text-center align-middle">
            @if (!$tieneComanda)
                <div class="btn-group-vertical btn-group-sm" role="group">
                    <button type="button" class="btn btn-info btn-xs btn-editar-item"
                        data-detalle-id="{{ $detalle->id }}" title="@lang('common.edit')" aria-label="@lang('common.edit')">
                        <i class="fas fa-edit"></i>
                    </button>

                    @can('aplicar descuentos')
                        <button type="button" class="btn btn-warning btn-xs js-discount-btn"
                            data-detalle-id="{{ $detalle->id }}" title="@lang('common.apply_discount')" aria-label="@lang('common.apply_discount')">
                            <i class="fas fa-tag"></i>
                        </button>
                    @endcan

                    <button type="button" class="btn btn-danger btn-xs js-remove-product"
                        data-detalle-id="{{ $detalle->id }}" title="@lang('common.delete')"
                        aria-label="@lang('common.delete')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            @else
                <small class="text-muted">
                    <i class="fas fa-lock"></i>
                </small>
            @endif
        </td>
    @endif
</tr>

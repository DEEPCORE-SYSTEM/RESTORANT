@props(['pedido'])

<div class="p-3 bg-light">
    <div class="d-flex justify-content-between mb-2">
        <small class="text-muted">@lang('common.subtotal'):</small>
        <small class="font-weight-bold">
            {{ __('common.currency_symbol') }}{{ number_format($pedido->subtotal, 2) }}
        </small>
    </div>
    <div class="d-flex justify-content-between mb-2">
        <small class="text-muted">@lang('common.tax'):</small>
        <small class="font-weight-bold">
            {{ __('common.currency_symbol') }}{{ number_format($pedido->impuesto, 2) }}
        </small>
    </div>
    @if ($pedido->descuento > 0)
        <div class="d-flex justify-content-between mb-2 text-danger">
            <small>@lang('common.discount'):</small>
            <small class="font-weight-bold">
                -{{ __('common.currency_symbol') }}{{ number_format($pedido->descuento, 2) }}
            </small>
        </div>
    @endif
    <hr class="my-2">
    <div class="d-flex justify-content-between align-items-center">
        <strong class="h5 mb-0">@lang('common.total'):</strong>
        <strong class="h4 text-primary mb-0">
            {{ __('common.currency_symbol') }}{{ number_format($pedido->total, 2) }}
        </strong>
    </div>
</div>

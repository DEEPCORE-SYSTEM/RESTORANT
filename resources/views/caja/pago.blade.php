@extends('layouts.app')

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
@endpush

@extends('layouts.app')

@section('title')
    @lang('caja.process_payment') - @lang('caja.order') #{{ $pedido->id }}
@endsection

@section('content')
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

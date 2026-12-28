@extends('layouts.app')

@section('title')
    @lang('menu.configuration')
@endsection

@section('content')
    <form action="{{ route('configuracion.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-cog mr-2"></i>
                            @lang('common.system_configuration')
                        </h3>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs" id="configTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="tab-empresa" data-toggle="tab" href="#panel-empresa"
                                    role="tab">
                                    <i class="fas fa-building mr-1"></i> @lang('caja.company')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-impuestos" data-toggle="tab" href="#panel-impuestos"
                                    role="tab">
                                    <i class="fas fa-percentage mr-1"></i> @lang('common.taxes')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-descuentos" data-toggle="tab" href="#panel-descuentos"
                                    role="tab">
                                    <i class="fas fa-tag mr-1"></i> @lang('common.discounts')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-moneda" data-toggle="tab" href="#panel-moneda" role="tab">
                                    <i class="fas fa-dollar-sign mr-1"></i> @lang('common.currency')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-sistema" data-toggle="tab" href="#panel-sistema" role="tab">
                                    <i class="fas fa-server mr-1"></i> @lang('common.system')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-inventario" data-toggle="tab" href="#panel-inventario"
                                    role="tab">
                                    <i class="fas fa-warehouse mr-1"></i> @lang('common.inventory')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-impresion" data-toggle="tab" href="#panel-impresion"
                                    role="tab">
                                    <i class="fas fa-print mr-1"></i> @lang('common.printing')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-notificaciones" data-toggle="tab" href="#panel-notificaciones"
                                    role="tab">
                                    <i class="fas fa-bell mr-1"></i> @lang('common.notifications')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-operacion" data-toggle="tab" href="#panel-operacion"
                                    role="tab">
                                    <i class="fas fa-cogs mr-1"></i> @lang('common.operation')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-facturacion" data-toggle="tab" href="#panel-facturacion"
                                    role="tab">
                                    <i class="fas fa-file-invoice mr-1"></i> @lang('configuracion.electronic_invoicing')
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content mt-3" id="configTabsContent">
                            @include('configuracion.partials.empresa')
                            @include('configuracion.partials.impuestos')
                            @include('configuracion.partials.descuentos')
                            @include('configuracion.partials.moneda')
                            @include('configuracion.partials.sistema')
                            @include('configuracion.partials.inventario')
                            @include('configuracion.partials.impresion')
                            @include('configuracion.partials.notificaciones')
                            @include('configuracion.partials.operacion')
                            @include('configuracion.partials.facturacion')
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i>
                            @lang('common.save_changes')
                        </button>
                        <a href="{{ route('configuracion.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times mr-1"></i>
                            @lang('caja.cancel')
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function previewImage(input, previewId) {
                if (input.files && input.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = document.getElementById(previewId);
                        if (preview) {
                            preview.src = e.target.result;
                            preview.style.display = 'block';
                        }
                    };
                    reader.readAsDataURL(input.files[0]);
                }
            }

            document.querySelectorAll('.custom-file-input').forEach(function(input) {
                input.addEventListener('change', function() {
                    const label = this.nextElementSibling;
                    if (label && this.files && this.files[0]) {
                        label.textContent = this.files[0].name;
                    }
                });
            });

            function updateCertificadoLabel(input) {
                const label = input.nextElementSibling;
                if (label && input.files && input.files[0]) {
                    label.textContent = input.files[0].name;
                }
            }
        });
    </script>
@endsection

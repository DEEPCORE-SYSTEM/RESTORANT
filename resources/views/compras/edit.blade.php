@extends('layouts.app')
@section('usesSelect2', '1')

@section('title')
    @lang('compras.edit_purchase') #{{ $compra->id }}
@endsection

@push('styles')
    <style>
        .producto-item {
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            margin-bottom: 10px;
            background: #f8f9fa;
        }

        .producto-item:hover {
            background: #e9ecef;
        }
    </style>
@endpush

@section('content')
    <form action="{{ route('compras.update', $compra) }}" method="POST" id="formCompra">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-info-circle mr-2"></i>@lang('compras.purchase_info')</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('compras.supplier')</label>
                                    <select name="proveedor_id" id="proveedor_id" class="form-control select2">
                                        <option value="">@lang('compras.no_supplier')</option>
                                        @foreach ($proveedores as $proveedor)
                                            <option value="{{ $proveedor->id }}"
                                                {{ $compra->proveedor_id == $proveedor->id ? 'selected' : '' }}>
                                                {{ $proveedor->nombre_completo }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>@lang('compras.document_type')</label>
                                    <select name="tipo_documento" class="form-control" required>
                                        <option value="factura"
                                            {{ $compra->tipo_documento == 'factura' ? 'selected' : '' }}>
                                            @lang('compras.invoice')
                                        </option>
                                        <option value="boleta" {{ $compra->tipo_documento == 'boleta' ? 'selected' : '' }}>
                                            @lang('compras.ticket')
                                        </option>
                                        <option value="nota" {{ $compra->tipo_documento == 'nota' ? 'selected' : '' }}>
                                            @lang('compras.note')
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>@lang('compras.document_number')</label>
                                    <input type="text" name="numero_documento" class="form-control"
                                        value="{{ $compra->numero_documento }}" placeholder="@lang('caja.invoice_number_placeholder')">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>@lang('compras.purchase_date') <span class="text-danger">*</span></label>
                                    <input type="date" name="fecha_compra" class="form-control"
                                        value="{{ $compra->fecha_compra->format('Y-m-d') }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>@lang('compras.due_date')</label>
                                    <input type="date" name="fecha_vencimiento" class="form-control"
                                        value="{{ $compra->fecha_vencimiento ? $compra->fecha_vencimiento->format('Y-m-d') : '' }}">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>@lang('compras.observations')</label>
                            <textarea name="observaciones" class="form-control" rows="2" placeholder="@lang('caja.additional_observations')">{{ $compra->observaciones }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-box mr-2"></i>@lang('compras.products')</h3>
                    </div>
                    <div class="card-body">
                        <div id="productos-list"></div>
                        <button type="button" class="btn btn-primary btn-sm" id="btn-agregar-producto">
                            <i class="fas fa-plus mr-1"></i>@lang('compras.add_product')
                        </button>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calculator mr-2"></i>@lang('compras.summary')</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-box mb-3">
                            <span class="info-box-icon bg-info"><i class="fas fa-dollar-sign"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">@lang('common.subtotal')</span>
                                <span class="info-box-number" id="subtotal">S/.0.00</span>
                            </div>
                        </div>
                        <div class="info-box mb-3">
                            <span class="info-box-icon bg-warning"><i class="fas fa-percent"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">@lang('reportes.tax')</span>
                                <span class="info-box-number" id="impuesto">S/.0.00</span>
                            </div>
                        </div>
                        <div class="info-box mb-3">
                            <span class="info-box-icon bg-success"><i class="fas fa-receipt"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">@lang('common.total')</span>
                                <span class="info-box-number" id="total">S/.0.00</span>
                            </div>
                        </div>

                        <hr>
                        <button type="submit" class="btn btn-success btn-lg btn-block">
                            <i class="fas fa-save mr-2"></i>@lang('compras.update_purchase')
                        </button>
                        <a href="{{ route('compras.show', $compra) }}" class="btn btn-default btn-block">
                            <i class="fas fa-times mr-2"></i>@lang('caja.cancel')
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        const productosData = @json($productos);
        const detallesCompra = @json($compra->detalles);
        let productoIndex = 0;
        const PORCENTAJE_IMPUESTO = 0.19;
        document.addEventListener('DOMContentLoaded', function() {
            inicializarSelect2();
            inicializarEventos();
            cargarDetallesExistentes();
        });

        function inicializarSelect2() {
            $('#proveedor_id').select2({
                placeholder: '@lang('caja.select_supplier')',
                allowClear: true
            });
        }

        function inicializarEventos() {
            $('#btn-agregar-producto').on('click', function() {
                agregarProducto();
            });
            $(document).on('change', '.select-producto', function() {
                const $item = $(this).closest('.producto-item');
                actualizarPrecioDesdeSelect($item, $(this));
                calcularTotal();
            });

            $(document).on('input', '.cantidad, .precio, .descuento', function() {
                calcularTotal();
            });
            $(document).on('click', '.btn-eliminar', function() {
                $(this).closest('.producto-item').remove();
                calcularTotal();
            });
        }

        function cargarDetallesExistentes() {
            if (detallesCompra.length === 0) {
                agregarProducto();
            } else {
                detallesCompra.forEach(function(detalle) {
                    agregarProducto(detalle);
                });
            }
        }

        function agregarProducto(detalle = null) {
            const datosProducto = {
                productoId: detalle ? detalle.producto_id : '',
                cantidad: detalle ? detalle.cantidad : 1,
                precio: detalle ? detalle.precio_unitario : '',
                descuento: detalle ? detalle.descuento : 0,
                observaciones: detalle ? (detalle.observaciones || '') : ''
            };
            const html = crearHTMLProductoItem(datosProducto, productoIndex);
            $('#productos-list').append(html);

            inicializarSelect2Producto(productoIndex);
            actualizarProductoIdHidden(productoIndex, datosProducto.productoId);

            productoIndex++;
            calcularTotal();
        }

        function crearHTMLProductoItem(datos, index) {
            const opcionesProductos = productosData.map(producto => {
                const selected = producto.id == datos.productoId ? 'selected' : '';
                return `<option value="${producto.id}" data-precio="${producto.precio}" ${selected}>${producto.nombre}</option>`;
            }).join('');

            return `
            <div class="producto-item" data-index="${index}">
                <input type="hidden" name="productos[${index}][producto_id]" 
                    class="producto-id" value="${datos.productoId}">
                <div class="row">
                    <div class="col-md-5">
                        <select class="form-control select-producto" required>
                            <option value="">@lang('caja.select_product_placeholder')</option>
                            ${opcionesProductos}
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" step="any" min="0" name="productos[${index}][cantidad]" 
                            class="form-control cantidad" value="${datos.cantidad}" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" step="any" min="0" name="productos[${index}][precio_unitario]" 
                            class="form-control precio" value="${datos.precio}" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" step="any" name="productos[${index}][descuento]" 
                            class="form-control descuento" value="${datos.descuento}">
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger btn-sm btn-eliminar">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-12">
                        <textarea name="productos[${index}][observaciones]" 
                            class="form-control form-control-sm" rows="1" 
                            placeholder="@lang('caja.observations_short')">${datos.observaciones}</textarea>
                    </div>
                </div>
            </div>
        `;
        }

        function inicializarSelect2Producto(index) {
            $(`[data-index="${index}"] .select-producto`).select2({
                placeholder: '@lang('caja.select_product_placeholder')'
            });
        }

        function actualizarPrecioDesdeSelect($item, $select) {
            const $option = $select.find('option:selected');
            const precio = $option.data('precio') || 0;
            const productoId = $select.val();

            $item.find('.precio').val(precio);
            $item.find('.producto-id').val(productoId);
        }

        function actualizarProductoIdHidden(index, productoId) {
            if (productoId) {
                $(`[data-index="${index}"] .producto-id`).val(productoId);
            }
        }

        function calcularTotal() {
            let subtotal = 0;

            $('.producto-item').each(function() {
                const cantidad = parseFloat($(this).find('.cantidad').val()) || 0;
                const precio = parseFloat($(this).find('.precio').val()) || 0;
                const descuento = parseFloat($(this).find('.descuento').val()) || 0;

                subtotal += (precio * cantidad) - descuento;
            });

            const impuesto = subtotal * PORCENTAJE_IMPUESTO;
            const total = subtotal + impuesto;

            actualizarResumen(subtotal, impuesto, total);
        }

        function actualizarResumen(subtotal, impuesto, total) {
            $('#subtotal').text('S/.' + subtotal.toFixed(2));
            $('#impuesto').text('S/.' + impuesto.toFixed(2));
            $('#total').text('S/.' + total.toFixed(2));
        }
    </script>
@endpush

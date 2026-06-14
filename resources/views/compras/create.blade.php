@extends('layouts.app')

@section('title')
    @lang('compras.new_purchase')
@endsection

@section('content')
    <form action="{{ route('compras.store') }}" method="POST" id="formCompra">
        @csrf

        <div class="row">
            <div class="col-12">

                <!-- DATOS GENERALES -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">@lang('compras.purchase_data')</h3>
                    </div>

                    <div class="card-body">

                        <div class="row">

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('compras.supplier')</label>
                                    <select name="proveedor_id" id="proveedor_id" class="form-control select2">
                                        <option value="">@lang('compras.no_supplier')</option>
                                        @foreach ($proveedores as $proveedor)
                                            <option value="{{ $proveedor->id }}">{{ $proveedor->nombre_completo }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>@lang('compras.document_type') *</label>
                                    <select name="tipo_documento" class="form-control" required>
                                        <option value="factura">@lang('compras.invoice')</option>
                                        <option value="boleta">@lang('compras.ticket')</option>
                                        <option value="nota">@lang('compras.note')</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>@lang('compras.document_number')</label>
                                    <input type="text" name="numero_documento" class="form-control"
                                        placeholder="@lang('common.document_example')">
                                </div>
                            </div>

                        </div>

                        <div class="row">

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>@lang('compras.purchase_date') *</label>
                                    <input type="date" name="fecha_compra" class="form-control"
                                        value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>@lang('compras.due_date')</label>
                                    <input type="date" name="fecha_vencimiento" class="form-control">
                                </div>
                            </div>

                        </div>

                        <div class="form-group">
                            <label>@lang('compras.observations')</label>
                            <textarea name="observaciones" class="form-control" rows="2" placeholder="@lang('caja.additional_observations')"></textarea>
                        </div>

                    </div>
                </div>

                <!-- PRODUCTOS -->
                <div class="card card-info card-outline">

                    <div class="card-header">
                        <h3 class="card-title">@lang('compras.purchase_products')</h3>
                    </div>

                    <div class="card-body">

                        <label>@lang('compras.search_products')</label>

                        <div class="input-group mb-3" style="position: relative;">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>

                            <input type="text" id="buscar-producto" class="form-control" placeholder="@lang('common.search_product_sku')"
                                autocomplete="off">

                            <div class="input-group-append">
                                <button type="button" class="btn btn-primary" id="btn-agregar-nuevo-producto">
                                    <i class="fas fa-plus mr-1"></i> @lang('compras.add_new')
                                </button>
                            </div>

                            <div id="sugerencias-productos" class="list-group"
                                style="position: absolute; top: 100%; left: 0; right: 0; z-index: 1000;
                             max-height: 300px; overflow-y: auto; display: none; border: 1px solid #ced4da;
                             border-radius: 0.25rem; background: white;">
                            </div>
                        </div>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-hover" id="tabla-productos">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>@lang('compras.product')</th>
                                        <th>@lang('common.quantity')</th>
                                        <th>@lang('compras.unit_cost')</th>
                                        <th>@lang('compras.discount_percent')</th>
                                        <th>@lang('compras.final_cost')</th>
                                        <th>@lang('compras.total')</th>
                                        <th>@lang('compras.profit_percent')</th>
                                        <th>@lang('compras.sale_price')</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="productos-tbody"></tbody>
                            </table>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('compras.total_items')</label>
                                    <input type="text" id="total-articulos" class="form-control" value="0.00" readonly>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('compras.total_net_amount')</label>
                                    <input type="text" id="importe-total-neto" class="form-control" value="S/. 0.00"
                                        readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card card-outline card-secondary">
                    <div class="card-body text-right">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save mr-2"></i>@lang('compras.save_purchase')
                        </button>
                        <a href="{{ route('compras.index') }}" class="btn btn-default">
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
        let productoIndex = 0;
        const AJAX_CONFIG = {
            calcularDetalleUrl: '{{ route('compras.calcular-detalle') }}',
            calcularTotalesUrl: '{{ route('compras.calcular-totales') }}',
            csrfToken: '{{ csrf_token() }}'
        };
        $(document).ready(function() {
            inicializarSelect2();
            inicializarBusquedaProductos();
            inicializarEventosProductos();
            inicializarValidacionFormulario();
        });

        function inicializarSelect2() {
            $('#proveedor_id').select2({
                placeholder: '@lang('common.select_label')',
                allowClear: true
            });
        }

        function inicializarBusquedaProductos() {
            const $buscarInput = $('#buscar-producto');
            const $sugerencias = $('#sugerencias-productos');
            $buscarInput.on('input', function() {
                const termino = $(this).val().trim();
                if (!termino) {
                    ocultarSugerencias();
                    return;
                }

                const productosFiltrados = filtrarProductos(termino);

                if (productosFiltrados.length === 1) {
                    agregarProducto(productosFiltrados[0]);
                    $buscarInput.val('');
                    ocultarSugerencias();
                } else {
                    mostrarSugerencias(productosFiltrados);
                }
            });
            $buscarInput.on('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const termino = $(this).val().trim();
                    if (termino) {
                        const productosFiltrados = filtrarProductos(termino);
                        if (productosFiltrados.length > 0) {
                            agregarProducto(productosFiltrados[0]);
                            $buscarInput.val('');
                            ocultarSugerencias();
                        }
                    }
                }
            });
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#buscar-producto, #sugerencias-productos').length) {
                    ocultarSugerencias();
                }
            });
        }

        function inicializarEventosProductos() {
            $('#btn-agregar-nuevo-producto').on('click', agregarProductoVacio);
            $(document).on('input', '.cantidad-compra, .coste-unitario, .descuento-porcentual', function() {
                calcularLineaTotalBackend($(this).closest('tr'));
            });
            $(document).on('input', '.precio-venta-unitario', function() {
                recalcularProfitMargin($(this).closest('tr'));
            });
            $(document).on('click', '.btn-eliminar-producto', function() {
                $(this).closest('tr').remove();
                renumerarFilas();
                calcularTotalesBackend();
            });
        }

        function inicializarValidacionFormulario() {
            $('#formCompra').on('submit', function(e) {
                if ($('#productos-tbody tr').length === 0) {
                    e.preventDefault();
                    alert('@lang('caja.must_add_at_least_one_product')');
                    return false;
                }
            });
        }

        function filtrarProductos(termino) {
            const terminoLower = termino.toLowerCase();
            return productosData.filter(producto => {
                return (producto.nombre && producto.nombre.toLowerCase().includes(terminoLower)) ||
                    (producto.sku && producto.sku.toLowerCase().includes(terminoLower)) ||
                    (producto.codigo_barras && producto.codigo_barras.toLowerCase().includes(terminoLower));
            });
        }

        function mostrarSugerencias(productos) {
            const $sugerencias = $('#sugerencias-productos').empty();

            if (productos.length === 0) {
                ocultarSugerencias();
                return;
            }

            productos.slice(0, 10).forEach(producto => {
                const $item = $('<a href="#" class="list-group-item list-group-item-action"></a>');
                const stock = (producto.stock_actual || 0).toFixed(2);
                const precio = (producto.coste_unitario || 0).toFixed(2);

                $item.html(`
                <div>
                    <strong>${producto.nombre}</strong><br>
                    <small class="text-muted">@lang('caja.stock_label') ${stock} | @lang('caja.price_label'): S/. ${precio}</small>
                </div>
            `);

                $item.on('click', function(e) {
                    e.preventDefault();
                    agregarProducto(producto);
                    $('#buscar-producto').val('');
                    ocultarSugerencias();
                });

                $sugerencias.append($item);
            });

            $sugerencias.show();
        }

        function ocultarSugerencias() {
            $('#sugerencias-productos').hide().empty();
        }

        function agregarProducto(producto) {
            const $filaExistente = $(`tr[data-producto-id="${producto.id}"]`);

            if ($filaExistente.length > 0) {
                const cantidadActual = parseFloat($filaExistente.find('.cantidad-compra').val()) || 0;
                $filaExistente.find('.cantidad-compra').val(cantidadActual + 1);
                calcularLineaTotalBackend($filaExistente);
                return;
            }
            const html = crearFilaProducto(producto, productoIndex, false);
            $('#productos-tbody').append(html);
            calcularLineaTotalBackend($(`tr[data-index="${productoIndex}"]`));
            productoIndex++;
        }

        function agregarProductoVacio() {
            const html = crearFilaProducto(null, productoIndex, true);
            $('#productos-tbody').append(html);

            const $fila = $(`tr[data-index="${productoIndex}"]`);
            const $select = $fila.find('.select-producto');
            $select.select2({
                placeholder: '@lang('caja.select_product')',
                width: '100%'
            });
            $select.on('change', function() {
                const productoId = $(this).val();
                const producto = productosData.find(p => p.id == productoId);

                if (producto) {
                    const $fila = $(this).closest('tr');
                    $fila.find('.coste-unitario').val((producto.coste_unitario || 0).toFixed(2));
                    $fila.find('.precio-venta-unitario').val((producto.precio_venta || 0).toFixed(2));
                    $fila.find('.stock-value').text((producto.stock_actual || 0).toFixed(2));
                    $fila.find('.stock-info').show();
                    calcularLineaTotalBackend($fila);
                }
            });

            productoIndex++;
        }

        function crearFilaProducto(producto, index, esVacio) {
            if (esVacio) {
                return crearFilaProductoVacio(index);
            }
            return crearFilaProductoConDatos(producto, index);
        }

        function crearFilaProductoVacio(index) {
            const opcionesProductos = productosData.map(p =>
                `<option value="${p.id}">${p.nombre}</option>`
            ).join('');

            return `
            <tr data-index="${index}">
                <td class="text-center">${index + 1}</td>
                <td>
                    <select name="productos[${index}][producto_id]" class="form-control form-control-sm select-producto" required>
                        <option value="">@lang('caja.select_product')</option>
                        ${opcionesProductos}
                    </select>
                    <small class="text-muted stock-info" style="display: none;">
                        @lang('caja.current_stock') <span class="stock-value">0</span> @lang('caja.unit_label')
                    </small>
                </td>
                <td>
                    <input type="number" step="any" min="0" name="productos[${index}][cantidad]" 
                        class="form-control form-control-sm cantidad-compra" 
                        value="1" required>
                    <select name="productos[${index}][unidad]" class="form-control form-control-sm mt-1">
                        <option value="UNIDAD" selected>@lang('caja.unit_label')</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="any" min="0" name="productos[${index}][precio_unitario]" 
                        class="form-control form-control-sm coste-unitario" 
                        value="0" required>
                </td>
                <td>
                    <input type="number" step="any" name="productos[${index}][descuento_porcentual]" 
                        class="form-control form-control-sm descuento-porcentual" 
                        value="0">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm costo-unitario-final" 
                        value="0.00" readonly>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm linea-total" 
                        value="0.00" readonly>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm profit-margin" 
                        value="0.00" readonly>
                </td>
                <td>
                    <input type="number" step="any" min="0" name="productos[${index}][precio_venta]" 
                        class="form-control form-control-sm precio-venta-unitario" 
                        value="0.00" step="any">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm btn-eliminar-producto">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        `;
        }

        function crearFilaProductoConDatos(producto, index) {
            const stock = (producto.stock_actual || 0).toFixed(2);
            const costeUnitario = (producto.coste_unitario || 0).toFixed(2);
            const precioVenta = (producto.precio_venta || 0).toFixed(2);

            return `
            <tr data-producto-id="${producto.id}" data-index="${index}">
                <td class="text-center">${index + 1}</td>
                <td>
                    <input type="hidden" name="productos[${index}][producto_id]" value="${producto.id}">
                    <strong>${producto.nombre}</strong><br>
                    <small class="text-muted">@lang('caja.current_stock') ${stock} @lang('caja.unit_label')</small>
                </td>
                <td>
                    <input type="number" step="any" min="0" name="productos[${index}][cantidad]" 
                        class="form-control form-control-sm cantidad-compra" 
                        value="1" required>
                    <select name="productos[${index}][unidad]" class="form-control form-control-sm mt-1">
                        <option value="UNIDAD" selected>@lang('caja.unit_label')</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="any" min="0" name="productos[${index}][precio_unitario]" 
                        class="form-control form-control-sm coste-unitario" 
                        value="${costeUnitario}" required>
                </td>
                <td>
                    <input type="number" step="any" name="productos[${index}][descuento_porcentual]" 
                        class="form-control form-control-sm descuento-porcentual" 
                        value="0">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm costo-unitario-final" 
                        value="0.00" readonly>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm linea-total" 
                        value="0.00" readonly>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm profit-margin" 
                        value="0.00" readonly>
                </td>
                <td>
                    <input type="number" step="any" min="0" name="productos[${index}][precio_venta]" 
                        class="form-control form-control-sm precio-venta-unitario" 
                        value="${precioVenta}" step="any">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm btn-eliminar-producto">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        `;
        }

        function renumerarFilas() {
            $('#productos-tbody tr').each(function(index) {
                $(this).find('td:first').text(index + 1);
            });
        }

        function calcularLineaTotalBackend($fila) {
            const productoId = $fila.find('input[name*="[producto_id]"]').val() ||
                $fila.find('.select-producto').val();
            const cantidad = parseFloat($fila.find('.cantidad-compra').val()) || 0;
            const precioUnitario = parseFloat($fila.find('.coste-unitario').val()) || 0;
            const descuentoPorcentual = parseFloat($fila.find('.descuento-porcentual').val()) || 0;
            if (!productoId) {
                return;
            }

            $.ajax({
                url: AJAX_CONFIG.calcularDetalleUrl,
                method: 'POST',
                data: {
                    _token: AJAX_CONFIG.csrfToken,
                    producto_id: productoId,
                    cantidad: cantidad,
                    precio_unitario: precioUnitario,
                    descuento_porcentual: descuentoPorcentual
                },
                success: function(response) {
                    if (response.success) {
                        actualizarValoresFila($fila, response);
                        calcularTotalesBackend();
                    }
                },
                error: function(xhr) {
                    console.error(@json(__('caja.error_calculating_detail_console')), xhr);
                    mostrarErrorCalculo(@json(__('caja.error_calculating_line_values')));
                }
            });
        }

        function actualizarValoresFila($fila, response) {
            $fila.find('.costo-unitario-final').val(response.costo_unitario_final.toFixed(2));
            $fila.find('.linea-total').val(response.linea_total.toFixed(2));
            $fila.find('.profit-margin').val(response.profit_margin.toFixed(2));
            if (!$fila.find('.precio-venta-unitario').is(':focus')) {
                $fila.find('.precio-venta-unitario').val(response.precio_venta.toFixed(2));
            } else {
                recalcularProfitMargin($fila);
            }
        }

        function recalcularProfitMargin($fila) {
            const costoUnitarioFinal = parseFloat($fila.find('.costo-unitario-final').val()) || 0;
            const precioVenta = parseFloat($fila.find('.precio-venta-unitario').val()) || 0;

            if (precioVenta > 0 && costoUnitarioFinal > 0) {
                const profitMargin = ((precioVenta - costoUnitarioFinal) / precioVenta * 100);
                $fila.find('.profit-margin').val(profitMargin.toFixed(2));
            } else {
                $fila.find('.profit-margin').val('0.00');
            }
        }

        function calcularTotalesBackend() {
            const productos = obtenerDatosProductos();

            if (productos.length === 0) {
                actualizarTotales({
                    total_articulos: 0,
                    importe_total_neto: 0
                });
                return;
            }

            $.ajax({
                url: AJAX_CONFIG.calcularTotalesUrl,
                method: 'POST',
                data: {
                    _token: AJAX_CONFIG.csrfToken,
                    productos: productos
                },
                success: function(response) {
                    if (response.success) {
                        actualizarTotales(response);
                    }
                },
                error: function(xhr) {
                    console.error(@json(__('caja.error_calculating_totals_console')), xhr);
                    mostrarErrorCalculo(@json(__('caja.error_calculating_totals')));
                }
            });
        }

        function obtenerDatosProductos() {
            const productos = [];

            $('#productos-tbody tr').each(function() {
                const $fila = $(this);
                const productoId = $fila.find('input[name*="[producto_id]"]').val() ||
                    $fila.find('.select-producto').val();
                const cantidad = parseFloat($fila.find('.cantidad-compra').val()) || 0;
                const precioUnitario = parseFloat($fila.find('.coste-unitario').val()) || 0;
                const descuentoPorcentual = parseFloat($fila.find('.descuento-porcentual').val()) || 0;

                if (productoId) {
                    productos.push({
                        producto_id: productoId,
                        cantidad: cantidad,
                        precio_unitario: precioUnitario,
                        descuento_porcentual: descuentoPorcentual
                    });
                }
            });

            return productos;
        }

        function actualizarTotales(response) {
            $('#total-articulos').val(response.total_articulos.toFixed(2));
            $('#importe-total-neto').val('S/. ' + response.importe_total_neto.toFixed(2));
        }

        function mostrarErrorCalculo(mensaje) {
            console.error(mensaje);
        }
    </script>
@endpush

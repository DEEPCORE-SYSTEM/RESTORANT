@extends('layouts.app')

@section('title', __('caja.sale'))

@push('styles')
    <style>
        /* ===== DISEÑO MODERNO Y PROFESIONAL ===== */

        /* Variables de color */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --light-bg: #f8f9fa;
            --border-color: #e9ecef;
            --text-muted: #6c757d;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        /* Tarjetas de productos mejoradas */
        .product-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            height: 100%;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            background: white;
            position: relative;
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: #667eea;
        }

        .product-card:hover::before {
            opacity: 1;
        }

        .product-card.processing {
            opacity: 0.6;
            pointer-events: none;
        }

        /* Contenedor de imagen mejorado */
        .product-image {
            height: 100px;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            position: relative;
            overflow: hidden;
        }

        .product-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.05);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .product-card:hover .product-image::after {
            opacity: 1;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.4s ease;
        }

        .product-image img.lazy-load-image {
            opacity: 0;
            transform: scale(1.1);
        }

        .product-image img:not(.lazy-load-image) {
            opacity: 1;
            transform: scale(1);
        }

        .product-image i {
            z-index: 1;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        /* Grid de productos */
        #productGrid {
            max-height: calc(100vh - 320px);
            overflow-y: auto;
            padding: 0.5rem;
        }

        #productGrid::-webkit-scrollbar {
            width: 8px;
        }

        #productGrid::-webkit-scrollbar-track {
            background: var(--light-bg);
            border-radius: 4px;
        }

        #productGrid::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 4px;
        }

        #productGrid::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        /* Panel de pedidos */
        #cartPanel {
            max-height: calc(100vh - 270px);
            overflow-y: auto;
            padding: 0.75rem;
        }

        #cartPanel::-webkit-scrollbar {
            width: 8px;
        }

        #cartPanel::-webkit-scrollbar-track {
            background: var(--light-bg);
            border-radius: 4px;
        }

        #cartPanel::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 4px;
        }

        #cartPanel::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        /* Filtros de categoría mejorados */
        .category-filter {
            border-radius: 20px;
            padding: 0.4rem 1rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            transition: all 0.3s;
            border: 2px solid var(--border-color);
            font-weight: 500;
        }

        .category-filter:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .category-filter.active {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border-color: #007bff;
            box-shadow: var(--shadow-md);
        }

        /* Tarjetas de pedidos mejoradas */
        .card[data-pedido-id] {
            border-radius: 12px;
            border: none;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s;
            margin-bottom: 1rem;
        }

        .card[data-pedido-id]:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .card[data-pedido-id] .card-header {
            border-radius: 12px 12px 0 0;
            border-bottom: 2px solid var(--border-color);
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        /* Tabla de items mejorada */
        .table-sm th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            border-bottom: 2px solid var(--border-color);
        }

        .cart-item {
            transition: background 0.2s;
        }

        .cart-item:hover {
            background: var(--light-bg);
        }

        /* Badges mejorados */
        .badge {
            padding: 0.35em 0.65em;
            font-weight: 600;
            border-radius: 6px;
            font-size: 0.75rem;
        }

        .badge-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        /* Resumen de totales mejorado */
        .bg-light {
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%) !important;
            border: 1px solid var(--border-color);
            border-radius: 8px;
        }

        .bg-light .border-top {
            border-top: 2px solid var(--border-color) !important;
        }

        /* Botones mejorados */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
            padding: 0.5rem 1rem;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }

        .btn-xs {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            border-radius: 6px;
        }

        /* Inputs mejorados */
        .form-control {
            border-radius: 8px;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        /* Card body compacto */
        .card-compact .card-body {
            padding: 0.75rem;
        }

        .card-body h6 {
            color: #2d3748;
            font-weight: 600;
        }

        /* Búsqueda mejorada */
        #searchProduct {
            border-radius: 20px;
            padding-left: 2.5rem;
        }

        .input-group-text {
            border-radius: 20px 0 0 20px;
            background: white;
            border-right: none;
        }

        /* Estado vacío mejorado */
        .text-center.py-5 {
            padding: 3rem 1rem;
        }

        .text-center.py-5 i {
            opacity: 0.3;
            filter: grayscale(100%);
        }

        /* Modal mejorado */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: var(--shadow-lg);
        }

        .modal-header {
            border-radius: 12px 12px 0 0;
        }

        /* Dropdown mejorado */
        .dropdown-menu {
            border-radius: 8px;
            border: none;
            box-shadow: var(--shadow-md);
            padding: 0.5rem;
        }

        .dropdown-item {
            border-radius: 6px;
            padding: 0.5rem 1rem;
            transition: all 0.2s;
        }

        .dropdown-item:hover {
            background: var(--light-bg);
            transform: translateX(4px);
        }

        /* Panel de edición mejorado */
        .item-edit-panel {
            border-radius: 8px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border: 1px solid var(--border-color);
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Input de cantidad mejorado */
        .cantidad-input {
            font-weight: 600;
            border: 2px solid #007bff !important;
        }

        .cantidad-input:focus {
            border-color: #0056b3 !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25) !important;
        }

        /* Mejoras en el header de pedidos */
        .card[data-pedido-id] .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%) !important;
        }

        /* Mejoras en botones del footer */
        .card-footer .btn {
            border-radius: 8px;
            padding: 0.6rem 1.2rem;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .card-footer .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Mejoras en el modal */
        .modal-content {
            overflow: hidden;
        }

        .modal-body .form-control-lg {
            font-size: 1.1rem;
            padding: 0.75rem;
        }

        .modal-body .input-group-lg .form-control {
            font-size: 1rem;
            padding: 0.75rem;
        }

        /* Mejoras en badges de estado */
        .badge-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
        }

        .badge-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }

        .badge-warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        }

        /* Botones de acción fijos */
        .btn-group-vertical {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            width: 100%;
        }

        .btn-group-vertical .btn {
            width: 100%;
            min-width: 45px;
            padding: 0.5rem 0.4rem;
            border-radius: 6px;
            transition: all 0.2s;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-group-vertical .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-group-vertical .btn-xs {
            padding: 0.45rem 0.4rem;
        }

        .btn-group-vertical .btn i {
            font-size: 0.9rem;
            margin: 0;
        }

        .btn-group-vertical .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            border: none;
            color: white;
        }

        .btn-group-vertical .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            border: none;
            color: #212529;
        }

        .btn-group-vertical .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            border: none;
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .product-image {
                height: 80px;
            }

            #productGrid {
                max-height: calc(100vh - 280px);
            }

            #cartPanel {
                max-height: calc(100vh - 240px);
            }
        }

        /* Utilidades */
        .text-xs {
            font-size: 0.75rem;
        }

        .text-sm-custom {
            font-size: 0.9rem;
        }
    </style>
@endpush

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);">
                <div class="card-header bg-white border-bottom-0 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-shopping-bag mr-2 text-primary"></i>
                            <span class="font-weight-bold">@lang('caja.sale')</span>
                        </h3>
                        <a href="{{ route('caja.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-arrow-left mr-1"></i> @lang('caja.back_to_cash')
                        </a>
                    </div>
                </div>
                <div class="card-body py-3">
                    <div class="row align-items-center">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="mb-2 d-block font-weight-bold text-dark">@lang('caja.sale_type_label')</label>
                            <div class="btn-group btn-group-toggle" data-toggle="buttons" role="group">
                                <label class="btn btn-outline-primary active">
                                    <input type="radio" name="tipo_venta" value="para_llevar" checked autocomplete="off">
                                    <i class="fas fa-shopping-bag mr-1"></i> @lang('common.takeout')
                                </label>
                                <label class="btn btn-outline-primary" id="btn-tipo-venta-mesa" style="display: none;">
                                    <input type="radio" name="tipo_venta" value="mesa" autocomplete="off">
                                    <i class="fas fa-table mr-1"></i> @lang('common.table')
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6" id="mesa-selector" style="display: none;">
                            <label class="mb-2 d-block font-weight-bold text-dark">@lang('common.select_table_label')</label>
                            <select class="form-control form-control-sm" id="mesa_id" name="mesa_id">
                                <option value="">-- @lang('common.select_table') --</option>
                                @foreach ($mesas as $mesa)
                                    <option value="{{ $mesa->id }}">@lang('common.table') {{ $mesa->numero }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 col-md-7">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-utensils mr-2 text-primary"></i>
                            <span class="font-weight-bold">@lang('common.menu')</span>
                        </h3>
                        <div class="mt-2 mt-md-0">
                            <div class="input-group" style="width: 220px;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-right-0">
                                        <i class="fas fa-search text-muted"></i>
                                    </span>
                                </div>
                                <input type="text" id="searchProduct" class="form-control border-left-0"
                                    placeholder="@lang('caja.search_product_placeholder')">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex flex-wrap align-items-center">
                            <button class="btn btn-sm category-filter active" data-category="all"
                                onclick="filterCategory('all')">
                                <i class="fas fa-th mr-1"></i>@lang('common.all')
                            </button>
                            @foreach ($categorias as $categoria)
                                <button class="btn btn-sm btn-outline-primary category-filter"
                                    data-category="{{ $categoria->id }}" onclick="filterCategory({{ $categoria->id }})">
                                    <i class="fas fa-tag mr-1"></i>{{ $categoria->nombre }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div id="productGrid" class="row mx-n1">
                        {{-- Optimización: Asegúrate de usar Eager Loading en el controlador: Category::with('productos') --}}
                        @foreach ($categorias as $categoria)
                            @foreach ($categoria->productos as $producto)
                                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 px-1 mb-2 product-item"
                                    data-category="{{ $categoria->id }}" data-name="{{ strtolower($producto->nombre) }}">

                                    <div class="card product-card card-compact"
                                        onclick="agregarProductoParaLlevar({{ $producto->id }}, {{ json_encode($producto->nombre) }}, {{ $producto->precio }}, event)">

                                        <div class="product-image">
                                            @if ($producto->imagen)
                                                <img data-src="{{ str_starts_with($producto->imagen, 'data:') ? $producto->imagen : asset($producto->imagen) }}"
                                                    src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                                                    alt="{{ $producto->nombre }}" class="lazy-load-image"
                                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                <i class="fas fa-utensils" style="display: none;"></i>
                                            @else
                                                <i class="fas fa-utensils"></i>
                                            @endif
                                        </div>

                                        <div class="card-body d-flex flex-column justify-content-between p-3">
                                            <div>
                                                <h6 class="font-weight-bold mb-2 text-dark"
                                                    style="font-size: 0.95rem; line-height: 1.3;"
                                                    title="{{ $producto->nombre }}">
                                                    {{ $producto->nombre }}
                                                </h6>
                                                @if ($producto->descripcion)
                                                    <p class="text-muted mb-2" style="font-size: 0.8rem; line-height: 1.4;">
                                                        {{ Str::limit($producto->descripcion, 40) }}
                                                    </p>
                                                @endif
                                            </div>

                                            <div
                                                class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                                <span class="badge badge-success font-weight-bold"
                                                    style="font-size: 0.9rem;">
                                                    S/.{{ number_format($producto->precio, 2) }}
                                                </span>
                                                @if ($producto->mostrar_stock && $producto->mensaje_stock)
                                                    <span class="badge badge-{{ $producto->badge_stock_class }}"
                                                        style="font-size: 0.75rem;">
                                                        {{ $producto->mensaje_stock }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-5">
            <div class="card border-0 h-100 shadow-sm"
                style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);">
                <div class="card-header bg-primary text-white py-3"
                    style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%) !important;">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-shopping-cart mr-2"></i>
                        <span id="pedidos-title">@lang('pedidos.orders_for_takeout')</span>
                    </h3>
                </div>
                <div id="cartPanel" class="card-body p-0">
                    @forelse($pedidosParaLlevar as $pedido)
                        <div class="card card-outline {{ $pedido->estado === 'borrador' ? 'card-secondary' : 'card-info' }} mb-2 shadow-sm"
                            data-pedido-id="{{ $pedido->id }}">
                            <div class="card-header py-1 px-2 d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold text-sm-custom">
                                    <i class="fas fa-receipt mr-1"></i> #{{ $pedido->id }}
                                    @if ($pedido->mesa)
                                        <span class="badge badge-warning text-dark ml-1">@lang('common.table')
                                            {{ $pedido->mesa->numero }}</span>
                                    @else
                                        <span class="badge badge-light ml-1">@lang('common.takeout')</span>
                                    @endif
                                </span>

                                <div class="card-tools d-flex align-items-center">
                                    <span
                                        class="badge badge-{{ $pedido->estado === 'borrador' ? 'secondary' : 'info' }} mr-1">
                                        {{ ucfirst(str_replace('_', ' ', $pedido->estado)) }}
                                    </span>

                                    @if ($pedido->estado === 'borrador')
                                        {{-- Optimización: Botón directo sin form, manejado por JS delegado --}}
                                        <button type="button"
                                            class="btn btn-xs btn-danger btn-eliminar-borrador-para-llevar"
                                            data-pedido-id="{{ $pedido->id }}" title="@lang('common.delete_draft')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    @endif

                                </div>
                            </div>

                            <div class="card-body p-3 bg-white">
                                @if ($pedido->tiene_detalles ?? $pedido->detalles->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-sm table-borderless mb-0">
                                            <thead>
                                                <tr class="border-bottom">
                                                    <th class="text-dark font-weight-bold"
                                                        style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                                        @lang('common.product_label')
                                                    </th>
                                                    <th class="text-center text-dark font-weight-bold" width="70"
                                                        style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                                        Cant.
                                                    </th>
                                                    <th class="text-right text-dark font-weight-bold" width="90"
                                                        style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                                        Total
                                                    </th>
                                                    @if ($pedido->estado === 'borrador')
                                                        <th width="60" class="text-center"
                                                            style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                                            Acciones
                                                        </th>
                                                    @endif
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($pedido->detalles as $detalle)
                                                    <tr class="cart-item border-bottom"
                                                        data-detalle-id="{{ $detalle->id }}"
                                                        data-pedido-id="{{ $pedido->id }}">
                                                        <td class="py-3">
                                                            <div class="d-flex flex-column">
                                                                <span class="font-weight-bold text-dark mb-1"
                                                                    style="font-size: 0.95rem;">
                                                                    {{ $detalle->producto->nombre }}
                                                                </span>
                                                                <small class="text-muted mb-1">
                                                                    <i
                                                                        class="fas fa-tag mr-1"></i>S/.{{ number_format($detalle->precio_unitario, 2) }}
                                                                    c/u
                                                                </small>

                                                                <div
                                                                    class="observaciones-display mt-1 {{ empty($detalle->observaciones) ? 'd-none' : '' }}">
                                                                    <small class="text-info">
                                                                        <i
                                                                            class="fas fa-info-circle mr-1"></i>{{ $detalle->observaciones }}
                                                                    </small>
                                                                </div>

                                                                <div class="item-edit-panel mt-2 p-3 bg-light rounded d-none shadow-sm"
                                                                    data-item-edit="{{ $detalle->id }}">
                                                                    <label
                                                                        class="small font-weight-bold text-dark mb-2">Observaciones:</label>
                                                                    <textarea class="form-control form-control-sm mb-2 observaciones-edit" rows="2"
                                                                        placeholder="@lang('caja.observations_placeholder')">{{ $detalle->observaciones }}</textarea>
                                                                    <div class="d-flex gap-2">
                                                                        <button type="button"
                                                                            class="btn btn-success btn-sm btn-guardar-item flex-fill">
                                                                            <i class="fas fa-check mr-1"></i>Guardar
                                                                        </button>
                                                                        <button type="button"
                                                                            class="btn btn-secondary btn-sm btn-cancelar-item flex-fill">
                                                                            <i class="fas fa-times mr-1"></i>Cancelar
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </td>

                                                        <td class="text-center align-middle">
                                                            @if ($pedido->estado === 'borrador')
                                                                <input type="number" step="any" min="0"
                                                                    class="form-control form-control-sm text-center cantidad-input border-primary"
                                                                    value="{{ $detalle->cantidad }}"
                                                                    data-detalle-id="{{ $detalle->id }}"
                                                                    style="width: 60px; font-weight: 600;">
                                                            @else
                                                                <span class="badge badge-secondary font-weight-bold"
                                                                    style="font-size: 0.9rem;">
                                                                    {{ $detalle->cantidad }}
                                                                </span>
                                                            @endif
                                                        </td>

                                                        <td class="text-right align-middle">
                                                            @if ($detalle->descuento != 0)
                                                                <small
                                                                    class="text-muted text-decoration-line-through d-block"
                                                                    style="font-size: 0.8rem;">
                                                                    S/.{{ number_format($detalle->subtotal, 2) }}
                                                                </small>
                                                                <span
                                                                    class="font-weight-bold {{ $detalle->descuento > 0 ? 'text-danger' : 'text-success' }}"
                                                                    style="font-size: 1rem;">
                                                                    S/.{{ number_format($detalle->subtotal - $detalle->descuento, 2) }}
                                                                </span>
                                                            @else
                                                                <span class="font-weight-bold text-dark"
                                                                    style="font-size: 1rem;">
                                                                    S/.{{ number_format($detalle->subtotal, 2) }}
                                                                </span>
                                                            @endif
                                                        </td>

                                                        @if ($pedido->estado === 'borrador')
                                                            <td class="text-center align-middle">
                                                                <div class="btn-group-vertical btn-group-sm"
                                                                    role="group">
                                                                    <button type="button"
                                                                        class="btn btn-info btn-xs btn-editar-item mb-1"
                                                                        data-detalle-id="{{ $detalle->id }}"
                                                                        data-pedido-id="{{ $pedido->id }}"
                                                                        title="@lang('common.edit_item')">
                                                                        <i class="fas fa-edit"></i>
                                                                    </button>
                                                                    @can('aplicar descuentos')
                                                                        <button type="button"
                                                                            class="btn btn-warning btn-xs btn-descuento-linea mb-1"
                                                                            data-detalle-id="{{ $detalle->id }}"
                                                                            data-pedido-id="{{ $pedido->id }}"
                                                                            data-subtotal="{{ $detalle->subtotal }}"
                                                                            data-descuento-actual="{{ $detalle->descuento }}"
                                                                            onclick="mostrarModalDescuentoLineaParaLlevar({{ $detalle->id }}, {{ $detalle->subtotal }}, {{ $detalle->descuento }}, {{ $pedido->id }})"
                                                                            title="@lang('common.apply_discount')">
                                                                            <i class="fas fa-tag"></i>
                                                                        </button>
                                                                    @endcan
                                                                    <button type="button"
                                                                        class="btn btn-danger btn-xs btn-eliminar"
                                                                        data-detalle-id="{{ $detalle->id }}"
                                                                        data-pedido-id="{{ $pedido->id }}"
                                                                        onclick="eliminarProductoParaLlevar({{ $detalle->id }}, {{ $pedido->id }})"
                                                                        title="@lang('common.delete')">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="bg-light p-3 mt-3 rounded shadow-sm">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">@lang('common.subtotal_label'):</span>
                                            <span
                                                class="font-weight-semibold">S/.{{ number_format($pedido->subtotal, 2) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted">@lang('common.tax'):</span>
                                            <span
                                                class="font-weight-semibold">S/.{{ number_format($pedido->impuesto, 2) }}</span>
                                        </div>
                                        @if ($pedido->descuento != 0)
                                            <div
                                                class="d-flex justify-content-between mb-2 {{ $pedido->descuento > 0 ? 'text-danger' : 'text-success' }}">
                                                <span class="font-weight-semibold">@lang('common.discount_label'):</span>
                                                <span
                                                    class="font-weight-bold">{{ $pedido->descuento > 0 ? '-' : '+' }}S/.{{ number_format(abs($pedido->descuento), 2) }}</span>
                                            </div>
                                        @endif
                                        <div
                                            class="d-flex justify-content-between align-items-center border-top pt-3 mt-2">
                                            <span class="font-weight-bold text-dark"
                                                style="font-size: 1.1rem;">@lang('common.total'):</span>
                                            <span class="text-primary font-weight-bold"
                                                style="font-size: 1.5rem;">S/.{{ number_format($pedido->total, 2) }}</span>
                                        </div>
                                    </div>
                                @else
                                    <div class="text-center py-5">
                                        <div class="mb-3">
                                            <i class="fas fa-shopping-basket fa-3x text-muted" style="opacity: 0.3;"></i>
                                        </div>
                                        <p class="text-muted mb-0 font-weight-medium">@lang('pedidos.add_products_to_order')</p>
                                    </div>
                                @endif
                            </div>

                            @if ($pedido->tiene_detalles ?? $pedido->detalles->count() > 0)
                                <div class="card-footer p-3 bg-white border-top">
                                    @php $hasModules = ($cocinaHabilitada ?? false) || ($barraHabilitada ?? false); @endphp

                                    @if (!$pedido->enviado_a_cocina_at && !in_array($pedido->estado, ['pagado']))
                                        @if ($hasModules)
                                            @can('ver mesas')
                                                <form action="{{ route('pedidos.enviar-cocina', $pedido) }}" method="POST"
                                                    id="formEnviarCocina{{ $pedido->id }}">
                                                    @csrf
                                                    <button type="submit"
                                                        class="btn btn-success btn-block font-weight-bold shadow-sm"
                                                        data-pedido-id="{{ $pedido->id }}"
                                                        style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                                        <i class="fas fa-paper-plane mr-2"></i> @lang('pedidos.send_to_kitchen_bar')
                                                    </button>
                                                </form>
                                            @endcan
                                        @else
                                            @can('procesar pagos')
                                                <a href="{{ route('caja.pago', $pedido) }}"
                                                    class="btn btn-primary btn-block font-weight-bold shadow-sm"
                                                    style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);">
                                                    <i class="fas fa-cash-register mr-2"></i> @lang('caja.process_direct_payment')
                                                </a>
                                            @endcan
                                        @endif
                                    @elseif(in_array($pedido->estado, ['lista', 'en_preparacion']))
                                        @can('ver mesas')
                                            <button type="button"
                                                class="btn btn-warning btn-block font-weight-bold shadow-sm"
                                                onclick="Utils.submitForm('{{ route('pedidos.solicitar-cuenta', $pedido) }}')"
                                                style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);">
                                                <i class="fas fa-money-bill-wave mr-2"></i> @lang('pedidos.request_bill')
                                            </button>
                                        @endcan
                                    @endif

                                    @if ($pedido->estado !== 'pagado' && $pedido->enviado_a_cocina_at)
                                        @can('procesar pagos')
                                            <a href="{{ route('caja.pago', $pedido) }}"
                                                class="btn btn-primary btn-block mt-2 font-weight-bold shadow-sm"
                                                style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);">
                                                <i class="fas fa-cash-register mr-2"></i> @lang('caja.process_payment')
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 px-3">
                            <div class="mb-4">
                                <i class="fas fa-utensils fa-4x text-muted" style="opacity: 0.2;"></i>
                            </div>
                            <h5 class="text-muted font-weight-bold mb-2">@lang('pedidos.no_active_orders')</h5>
                            <p class="text-muted mb-0">@lang('pedidos.add_products_from_menu_to_create')</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @can('aplicar descuentos')
        <div class="modal fade" id="modalDescuentoLineaParaLlevar" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-sm" role="document">
                <div class="modal-content border-0">
                    <div class="modal-header bg-warning py-3"
                        style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%) !important;">
                        <h5 class="modal-title text-white font-weight-bold mb-0">
                            <i class="fas fa-tag mr-2"></i>Aplicar Descuento
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formDescuentoLineaParaLlevar" method="POST">
                        @csrf
                        <input type="hidden" id="modalDetalleIdParaLlevar" name="detalle_id">
                        <input type="hidden" id="modalPedidoIdParaLlevar">
                        <div class="modal-body p-4">
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-dark mb-2 d-block">@lang('pedidos.item_subtotal')</label>
                                <input type="text"
                                    class="form-control form-control-lg font-weight-bold border-0 bg-light text-center"
                                    id="modalSubtotalParaLlevar" readonly style="font-size: 1.1rem;">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-dark mb-2 d-block">@lang('caja.discount_amount')</label>
                                <div class="input-group input-group-lg">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-white font-weight-bold">S/.</span>
                                    </div>
                                    <input type="number" step="any" name="descuento" id="modalDescuentoMontoParaLlevar"
                                        class="form-control" value="0" required>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Máximo: S/.<span id="maxDescuentoParaLlevar" class="font-weight-bold">0.00</span>
                                </small>
                            </div>
                            <div class="form-group mb-4">
                                <label class="small font-weight-bold text-dark mb-2 d-block">@lang('pedidos.reason_optional')</label>
                                <input type="text" name="motivo" id="modalMotivoDescuentoParaLlevar"
                                    class="form-control" placeholder="Motivo del descuento (opcional)">
                            </div>
                            <div class="alert alert-info border-0 shadow-sm mb-0 text-center py-3"
                                style="background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);">
                                <div class="mb-1">
                                    <strong class="text-dark">Total con descuento:</strong>
                                </div>
                                <div class="h4 mb-0 font-weight-bold text-primary">
                                    S/.<span id="subtotalConDescuentoParaLlevar">0.00</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top-0 py-3 px-4">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                <i class="fas fa-times mr-1"></i>@lang('caja.cancel')
                            </button>
                            <button type="submit" class="btn btn-warning font-weight-bold">
                                <i class="fas fa-check mr-1"></i>Aplicar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection
@push('scripts')
    <script>
        // 1. Configuración Centralizada (Evita mezclar Blade con JS en todo el código)
        const AppConfig = {
            baseUrl: '{{ rtrim(url('/'), '/') }}',
            csrfToken: '{{ csrf_token() }}',
            routes: {
                ventaParaLlevar: '{{ route('caja.venta-para-llevar') }}',
                crearPedido: '{{ route('caja.crear-pedido-para-llevar') }}',
                eliminarBorrador: '{{ route('pedidos.eliminar-borrador', ['pedido' => ':id']) }}',
                actualizarObservaciones: '{{ route('pedidos.actualizar-observaciones', ['detalle' => ':id']) }}',
                aplicarDescuento: '{{ route('pedidos.aplicar-descuento-linea', ['detalle' => ':id']) }}',
                actualizarCantidad: '{{ route('pedidos.actualizar-cantidad', ['detalle' => ':id']) }}',
                eliminarProducto: '{{ route('pedidos.eliminar-producto', ['detalle' => ':id']) }}'
            },
            lang: {
                updating: "@lang('caja.updating_orders')",
                errorPanel: "@lang('caja.error_updating_panel')",
                errorUpdate: "@lang('caja.error_updating_orders')",
                notFound: "@lang('caja.could_not_find_orders_panel')",
                confirmDeleteDraft: "@lang('caja.are_you_sure_delete_draft')",
                maxDiscount: @json(__('caja.discount_cannot_exceed_subtotal')),
                errorSave: "@lang('caja.error_saving_changes')",
                qtyUpdated: "@lang('caja.quantity_updated_successfully')",
                errorQty: "@lang('caja.error_updating_quantity')",
                mustSelectTable: @json(__('caja.must_select_table')),
                productAdded: "@lang('caja.product_added_successfully')",
                errorAdd: "@lang('caja.error_adding_product')",
                discountApplied: "@lang('caja.discount_applied_successfully')",
                errorDiscount: "@lang('caja.error_applying_discount')",
                confirmDeleteProd: "@lang('caja.delete_product_from_order')",
                orderSent: "@lang('caja.order_sent_successfully')",
                errorSend: "@lang('caja.error_sending_order')",
                tableOrders: "@lang('caja.table_orders')",
                takeoutOrders: @json(__('pedidos.orders_for_takeout'))
            },
            permissions: {
                aplicarDescuentos: @json(auth()->user()->can('aplicar descuentos'))
            }
        };

        // 2. Utilidades Generales
        const Utils = {
            showToast: (msg, type) => {
                if (window.showToast) window.showToast(msg, type);
            },
            // Reemplaza la creación manual de forms repetitiva
            submitForm: (actionUrl, method = 'POST', extraFields = {}) => {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = actionUrl;

                const fields = {
                    '_token': AppConfig.csrfToken,
                    ...extraFields
                };

                if (method !== 'POST') fields['_method'] = method;

                Object.entries(fields).forEach(([name, value]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
            },
            replaceUrlId: (url, id) => url.replace(':id', id)
        };

        // 3. Lógica del Panel de Pedidos
        function recargarPanelPedidos() {
            const cartPanel = document.getElementById('cartPanel');
            if (!cartPanel) return;

            const originalContent = cartPanel.innerHTML;

            cartPanel.innerHTML = `
            <div class="text-center py-5">
                <i class="fas fa-spinner fa-spin fa-2x text-muted mb-3"></i>
                <p class="text-muted">${AppConfig.lang.updating}</p>
            </div>
        `;

            axios.get(AppConfig.routes.ventaParaLlevar, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    }
                })
                .then(response => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(response.data, 'text/html');
                    const newCartPanel = doc.querySelector('#cartPanel');

                    if (newCartPanel) {
                        cartPanel.innerHTML = newCartPanel.innerHTML;
                    } else {
                        console.warn(AppConfig.lang.notFound);
                        cartPanel.innerHTML = originalContent;
                    }
                    // Ya no necesitamos llamar a inicializarEventosPedidos() gracias a la delegación
                    cargarImagenesDiferidas();
                })
                .catch(error => {
                    console.error(AppConfig.lang.errorPanel, error);
                    cartPanel.innerHTML = originalContent;
                    cargarImagenesDiferidas();
                    Utils.showToast(AppConfig.lang.errorUpdate, 'error');
                });
        }

        // 4. Delegación de Eventos (Event Delegation) - Se ejecuta una sola vez
        document.addEventListener('DOMContentLoaded', () => {
            // --- Eventos Click Delegados ---
            document.addEventListener('click', function(e) {
                const target = e.target;

                // A. Eliminar Borrador
                const btnEliminarBorrador = target.closest('.btn-eliminar-borrador-para-llevar');
                if (btnEliminarBorrador) {
                    if (!confirm(AppConfig.lang.confirmDeleteDraft)) return;
                    const url = Utils.replaceUrlId(AppConfig.routes.eliminarBorrador, btnEliminarBorrador
                        .dataset.pedidoId);
                    Utils.submitForm(url, 'DELETE');
                    return;
                }

                // B. Editar Item (Mostrar Panel)
                const btnEditar = target.closest('.btn-editar-item');
                if (btnEditar) {
                    const detalleId = btnEditar.dataset.detalleId;
                    const pedidoId = btnEditar.dataset.pedidoId;
                    const row = document.querySelector(
                        `tr[data-detalle-id="${detalleId}"][data-pedido-id="${pedidoId}"]`);
                    if (!row) return;

                    const editPanel = row.querySelector(`[data-item-edit="${detalleId}"]`);

                    // Ocultar otros paneles
                    document.querySelectorAll(`tr[data-pedido-id="${pedidoId}"] .item-edit-panel`).forEach(
                        panel => {
                            if (panel !== editPanel) panel.style.display = 'none';
                        });

                    editPanel.style.display = (editPanel.style.display === 'none') ? 'block' : 'none';
                    return;
                }

                // C. Cancelar Edición
                const btnCancelar = target.closest('.btn-cancelar-item');
                if (btnCancelar) {
                    btnCancelar.closest('.item-edit-panel').style.display = 'none';
                    return;
                }

                // D. Guardar Item
                const btnGuardar = target.closest('.btn-guardar-item');
                if (btnGuardar) {
                    handleGuardarItem(btnGuardar);
                    return;
                }
            });

            // --- Eventos Change Delegados (Inputs de Cantidad) ---
            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('cantidad-input')) {
                    handleCantidadChange(e.target);
                }
            });

            // --- Manejo de tipos de venta ---
            const mesaSelector = document.getElementById('mesa-selector');
            const pedidosTitle = document.getElementById('pedidos-title');
            let datosCargados = false;

            // Asegurar que el selector esté oculto inicialmente
            if (mesaSelector) {
                mesaSelector.style.display = 'none';
            }

            // Función para verificar si los datos están cargados
            function verificarDatosCargados() {
                // Verificar que el select de mesas tenga opciones cargadas
                const selectMesa = document.getElementById('mesa_id');
                if (selectMesa && selectMesa.options.length > 1) {
                    datosCargados = true;
                    return true;
                }
                return false;
            }

            // Esperar a que los datos estén cargados antes de mostrar el selector
            document.querySelectorAll('input[name="tipo_venta"]').forEach(input => {
                input.addEventListener('change', function() {
                    if (this.value === 'mesa') {
                        // Solo mostrar si los datos ya están cargados
                        if (verificarDatosCargados() && mesaSelector) {
                            mesaSelector.style.display = 'block';
                        } else if (!datosCargados) {
                            // Si aún no están cargados, esperar un poco más
                            setTimeout(function() {
                                if (verificarDatosCargados() && mesaSelector) {
                                    mesaSelector.style.display = 'block';
                                }
                            }, 500);
                        }
                        if (pedidosTitle) pedidosTitle.textContent = AppConfig.lang.tableOrders;
                    } else {
                        if (mesaSelector) mesaSelector.style.display = 'none';
                        const mesaInput = document.getElementById('mesa_id');
                        if (mesaInput) mesaInput.value = '';
                        if (pedidosTitle) pedidosTitle.textContent = AppConfig.lang.takeoutOrders;
                    }
                });
            });

            // Marcar datos como cargados cuando la página esté lista
            $(document).ready(function() {
                // Esperar a que los datos estén completamente cargados
                function intentarCargarDatos() {
                    if (verificarDatosCargados()) {
                        // Si los datos están cargados y "mesa" está seleccionado, mostrar el selector
                        const tipoVentaMesa = document.querySelector(
                            'input[name="tipo_venta"][value="mesa"]');
                        if (tipoVentaMesa && tipoVentaMesa.checked && mesaSelector) {
                            mesaSelector.style.display = 'block';
                        }
                    } else {
                        // Si aún no están cargados, intentar de nuevo
                        setTimeout(intentarCargarDatos, 200);
                    }
                }

                // Iniciar la verificación después de un pequeño delay
                setTimeout(intentarCargarDatos, 500);
            });

            // Búsqueda de productos
            document.getElementById('searchProduct')?.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                document.querySelectorAll('.product-item').forEach(item => {
                    const name = item.getAttribute('data-name');
                    item.style.display = name.includes(searchTerm) ? '' : 'none';
                });
            });

            // Carga inicial de imágenes
            setTimeout(cargarImagenesDiferidas, 200);

            // Inicializar jQuery events si existe
            waitForJQuery(initJQueryEvents);
        });

        // 5. Funciones Específicas de Lógica

        function handleGuardarItem(btn) {
            const panel = btn.closest('.item-edit-panel');
            const detalleId = panel.dataset.itemEdit;
            const observaciones = panel.querySelector('.observaciones-edit').value;
            const descuentoInput = panel.querySelector('.descuento-edit');
            const descuento = descuentoInput ? (parseFloat(descuentoInput.value) || 0) : 0;
            const maxDescuento = descuentoInput ? parseFloat(descuentoInput.dataset.max || 0) : 0;

            if (descuento > maxDescuento) {
                Utils.showToast(AppConfig.lang.maxDiscount, 'warning');
                return;
            }

            btn.disabled = true;
            const cancelBtn = panel.querySelector('.btn-cancelar-item');
            if (cancelBtn) cancelBtn.disabled = true;

            // Guardar observaciones
            const urlObs = Utils.replaceUrlId(AppConfig.routes.actualizarObservaciones, detalleId);
            axios.post(urlObs, {
                observaciones
            }, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).catch(() => {});

            // Guardar descuento si aplica
            if (AppConfig.permissions.aplicarDescuentos && descuentoInput) {
                const formData = new FormData();
                formData.append('descuento', descuento);
                formData.append('motivo', '');
                const urlDesc = Utils.replaceUrlId(AppConfig.routes.aplicarDescuento, detalleId);

                axios.post(urlDesc, formData)
                    .then(response => {
                        if (response.data?.success) recargarPanelPedidos();
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Utils.showToast(AppConfig.lang.errorSave, 'error');
                    })
                    .finally(() => {
                        btn.disabled = false;
                        if (cancelBtn) cancelBtn.disabled = false;
                    });
            } else {
                recargarPanelPedidos();
            }
        }

        function handleCantidadChange(input) {
            // Evitar doble disparo si el valor no cambió realmente (para blur)
            if (input.dataset.originalValue === input.value) return;

            const detalleId = input.dataset.detalleId;
            const nuevaCantidad = parseFloat(input.value) || 0;

            input.disabled = true;
            const url = Utils.replaceUrlId(AppConfig.routes.actualizarCantidad, detalleId);

            axios.post(url, {
                    cantidad: nuevaCantidad
                })
                .then(response => {
                    if (response.data.success) {
                        Utils.showToast(AppConfig.lang.qtyUpdated, 'success');
                        recargarPanelPedidos();
                    }
                    input.disabled = false;
                })
                .catch(error => {
                    console.error('Error:', error);
                    Utils.showToast(AppConfig.lang.errorQty, 'error');
                    input.disabled = false;
                });

            input.dataset.originalValue = input.value;
        }

        function filterCategory(categoryId) {
            document.querySelectorAll('.product-item').forEach(item => {
                const itemCategory = item.getAttribute('data-category');
                item.style.display = (categoryId === 'all' || itemCategory == categoryId) ? '' : 'none';
            });

            document.querySelectorAll('.category-filter').forEach(btn => {
                btn.classList.toggle('active',
                    (categoryId === 'all' && btn.getAttribute('data-category') === 'all') ||
                    (btn.getAttribute('data-category') == categoryId)
                );
            });
        }

        // 6. Manejo de Imágenes (Lazy Load)
        let imagenesCargadas = 0;
        let totalImagenes = 0;
        let botonMesaMostrado = false;

        function mostrarBotonMesa() {
            if (!botonMesaMostrado) {
                const btnMesa = document.getElementById('btn-tipo-venta-mesa');
                if (btnMesa) {
                    btnMesa.style.display = '';
                    botonMesaMostrado = true;
                }
            }
        }

        function cargarImagen(img) {
            if (!img || !img.dataset.src || img.src.includes(img.dataset.src)) return;

            const tempImg = new Image();
            const src = img.dataset.src;

            tempImg.onload = () => {
                if (img.dataset.src === src) { // Verificar si sigue siendo relevante
                    img.src = src;
                    img.style.opacity = '1';
                    img.classList.remove('lazy-load-image');
                    imagenesCargadas++;
                    
                    // Mostrar botón de mesa cuando se hayan cargado al menos el 50% de las imágenes
                    // o después de 2 segundos
                    if (!botonMesaMostrado && (imagenesCargadas >= Math.max(1, totalImagenes * 0.3) || imagenesCargadas >= 5)) {
                        mostrarBotonMesa();
                    }
                }
            };
            tempImg.onerror = () => {
                img.style.display = 'none';
                const icon = img.nextElementSibling;
                if (icon?.tagName === 'I') icon.style.display = 'block';
                imagenesCargadas++;
                
                // Mostrar botón incluso si hay errores de carga
                if (!botonMesaMostrado && imagenesCargadas >= Math.max(1, totalImagenes * 0.3)) {
                    mostrarBotonMesa();
                }
            };
            tempImg.src = src;
        }

        function cargarImagenesDiferidas() {
            const imagenes = document.querySelectorAll('img.lazy-load-image[data-src]');
            totalImagenes = imagenes.length;
            
            if (imagenes.length === 0) {
                // Si no hay imágenes, mostrar el botón inmediatamente
                mostrarBotonMesa();
                return;
            }

            // Mostrar el botón después de 2 segundos como máximo, incluso si no se han cargado todas las imágenes
            setTimeout(function() {
                if (!botonMesaMostrado) {
                    mostrarBotonMesa();
                }
            }, 2000);

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries, obs) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            cargarImagen(entry.target);
                            obs.unobserve(entry.target);
                        }
                    });
                }, {
                    rootMargin: '50px'
                });

                imagenes.forEach(img => observer.observe(img));
            } else {
                // Fallback
                imagenes.forEach(img => cargarImagen(img));
            }
        }

        // 7. Funciones Públicas (llamadas desde el HTML onclick)
        window.agregarProductoParaLlevar = function(productoId, productoNombre, precio, event) {
            if (event) event.stopPropagation();

            const card = event?.currentTarget;
            if (card?.classList.contains('processing')) return;

            if (card) {
                card.classList.add('processing');
                card.style.opacity = '0.5';
                card.style.pointerEvents = 'none';
            }

            const tipoVenta = document.querySelector('input[name="tipo_venta"]:checked').value;
            const mesaId = document.getElementById('mesa_id')?.value;

            if (tipoVenta === 'mesa' && !mesaId) {
                Utils.showToast(AppConfig.lang.mustSelectTable, 'error');
                resetCard(card);
                return;
            }

            axios.post(AppConfig.routes.crearPedido, {
                    producto_id: productoId,
                    cantidad: 1,
                    observaciones: null,
                    tipo_venta: tipoVenta,
                    mesa_id: mesaId || null
                }, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (response.data?.success) {
                        Utils.showToast(response.data.message || AppConfig.lang.productAdded, 'success');
                        recargarPanelPedidos();
                    } else {
                        Utils.showToast(AppConfig.lang.errorAdd, 'error');
                    }
                })
                .catch(error => {
                    const msg = error.response?.data?.message || error.message || AppConfig.lang.errorAdd;
                    Utils.showToast(msg, 'error');
                })
                .finally(() => resetCard(card));
        };

        function resetCard(card) {
            if (!card) return;
            card.classList.remove('processing');
            card.style.opacity = '1';
            card.style.pointerEvents = 'auto';
        }

        window.eliminarProductoParaLlevar = function(detalleId, pedidoId) {
            const action = () => {
                const url = Utils.replaceUrlId(AppConfig.routes.eliminarProducto, detalleId);
                Utils.submitForm(url);
            };

            if (window.customConfirm) {
                window.customConfirm(AppConfig.lang.confirmDeleteProd).then(c => {
                    if (c) action();
                });
            } else if (confirm(AppConfig.lang.confirmDeleteProd)) {
                action();
            }
        }

        // Lógica para Modales y jQuery
        @can('aplicar descuentos')
            window.mostrarModalDescuentoLineaParaLlevar = function(detalleId, subtotal, descuentoActual, pedidoId) {
                const el = (id) => document.getElementById(id);

                el('modalDetalleIdParaLlevar').value = detalleId;
                el('modalPedidoIdParaLlevar').value = pedidoId;
                el('modalSubtotalParaLlevar').value = 'S/.' + subtotal.toFixed(2);
                el('maxDescuentoParaLlevar').textContent = subtotal.toFixed(2);

                const inputMonto = el('modalDescuentoMontoParaLlevar');
                inputMonto.value = descuentoActual.toFixed(2);
                inputMonto.max = subtotal;

                el('modalMotivoDescuentoParaLlevar').value = '';

                const form = el('formDescuentoLineaParaLlevar');
                form.action = Utils.replaceUrlId(AppConfig.routes.aplicarDescuento, detalleId);

                // Actualizar visualización
                const updateSubtotal = () => {
                    const s = parseFloat(el('modalSubtotalParaLlevar').value.replace('S/.', '')) || 0;
                    const d = parseFloat(inputMonto.value) || 0;
                    el('subtotalConDescuentoParaLlevar').textContent = Math.max(0, s - d).toFixed(2);
                };

                // Remover listeners viejos para evitar duplicados (hack limpio)
                const newInput = inputMonto.cloneNode(true);
                inputMonto.parentNode.replaceChild(newInput, inputMonto);
                newInput.addEventListener('input', updateSubtotal);
                updateSubtotal();

                // Manejo del submit
                const newForm = form.cloneNode(true);
                form.parentNode.replaceChild(newForm, form);

                newForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const d = parseFloat(el('modalDescuentoMontoParaLlevar').value) || 0;
                    const s = parseFloat(el('modalSubtotalParaLlevar').value.replace('S/.', '')) || 0;

                    if (d > s) return Utils.showToast(AppConfig.lang.maxDiscount, 'warning');

                    const fd = new FormData(this);
                    const url = Utils.replaceUrlId(AppConfig.routes.aplicarDescuento, el(
                        'modalDetalleIdParaLlevar').value);

                    axios.post(url, fd).then(res => {
                        if (res.data?.success) {
                            $('#modalDescuentoLineaParaLlevar').modal('hide');
                            Utils.showToast(AppConfig.lang.discountApplied, 'success');
                            recargarPanelPedidos();
                        } else {
                            Utils.showToast(AppConfig.lang.errorDiscount, 'error');
                        }
                    }).catch(err => Utils.showToast(err.response?.data?.message || AppConfig.lang
                        .errorDiscount, 'error'));
                });

                waitForJQuery(() => $('#modalDescuentoLineaParaLlevar').modal('show'));
            };
        @endcan

        // 8. Integración jQuery (Solo lo necesario)
        function waitForJQuery(callback) {
            if (window.jQuery) callback();
            else setTimeout(() => waitForJQuery(callback), 100);
        }

        function initJQueryEvents() {
            const $ = window.jQuery;
            // Evento Enviar Cocina
            $(document).on('submit', 'form[id^="formEnviarCocina"]', function(e) {
                e.preventDefault();
                const form = $(this);
                const btn = form.find('button[type="submit"]');
                const originalHtml = btn.html();

                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Enviando...');

                axios.post(form.attr('action'), form.serialize())
                    .then(() => {
                        Utils.showToast(AppConfig.lang.orderSent, 'success');
                        recargarPanelPedidos();
                    })
                    .catch(err => {
                        Utils.showToast(err.response?.data?.message || AppConfig.lang.errorSend, 'error');
                        btn.prop('disabled', false).html(originalHtml);
                    });
            });
        }
    </script>
@endpush

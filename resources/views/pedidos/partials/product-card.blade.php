@props(['producto', 'categoria'])

@php
    $nombre = $producto->nombre;
    $descripcion = $producto->descripcion ? \Illuminate\Support\Str::limit($producto->descripcion, 50) : null;
@endphp

<div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 mb-3 product-item" data-category="{{ $categoria->id }}"
    data-name="{{ strtolower($nombre) }}">
    <div class="card product-card h-100 shadow-sm js-product-card" data-producto-id="{{ $producto->id }}"
        data-producto-nombre="{{ $nombre }}" data-producto-precio="{{ $producto->precio }}"
        data-sin-stock="{{ $producto->sin_stock ? '1' : '0' }}" role="button" tabindex="0">
        <div class="product-image {{ $producto->imagen ? 'has-image' : '' }}">
            @if ($producto->imagen)
                <img src="{{ str_starts_with($producto->imagen, 'data:') ? $producto->imagen : asset($producto->imagen) }}"
                    alt="{{ $nombre }}" loading="{{ $productIndex <= 8 ? 'eager' : 'lazy' }}"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <i class="fas fa-utensils product-img-icon" style="display: none;"></i>
            @else
                <i class="fas fa-utensils product-img-icon"></i>
            @endif
        </div>
        <div class="card-body p-2">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h6 class="card-title mb-0 font-weight-bold product-card-title">
                    {{ $nombre }}
                </h6>
                <div class="text-right">
                    <span class="badge badge-success d-block">
                        {{ __('common.currency_symbol') }}{{ number_format($producto->precio, 2) }}
                    </span>
                    @if ($producto->mostrar_stock && $producto->mensaje_stock)
                        <span class="badge badge-{{ $producto->badge_stock_class }} mt-1 d-block">
                            {{ $producto->mensaje_stock }}
                        </span>
                    @endif
                </div>
            </div>
            @if ($descripcion)
                <p class="card-text text-muted small mb-2 text-xs">
                    {{ $descripcion }}
                </p>
            @endif
            <small class="text-muted">
                <i class="fas fa-tag mr-1"></i>{{ $categoria->nombre }}
            </small>
        </div>
    </div>
</div>

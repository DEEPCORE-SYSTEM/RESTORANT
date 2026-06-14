@props(['producto', 'categoria'])

@php
    $nombre = $producto->nombre;
    $descripcion = $producto->descripcion ? \Illuminate\Support\Str::limit($producto->descripcion, 50) : null;
@endphp

<div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 mb-3 product-item" data-category="{{ $categoria->id }}"
    data-name="{{ strtolower($nombre) }}">
    <div class="card product-card h-100 shadow-sm js-product-card" data-producto-id="{{ $producto->id }}"
        data-producto-nombre="{{ $nombre }}" data-producto-precio="{{ $producto->precio }}"
        data-sin-stock="{{ $producto->sin_stock ? '1' : '0' }}" role="button" tabindex="0"
        style="cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;">
        <div class="product-image {{ $producto->imagen ? 'has-image' : '' }}"
            style="height: 120px; overflow: hidden; position: relative; background: #f8f9fa;">
            @if ($producto->imagen)
                <img src="{{ str_starts_with($producto->imagen, 'data:') ? $producto->imagen : asset($producto->imagen) }}"
                    alt="{{ $nombre }}" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy"
                    fetchpriority="low"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <i class="fas fa-utensils"
                    style="display: none; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 3rem; color: #dee2e6;"></i>
            @else
                <i class="fas fa-utensils"
                    style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 3rem; color: #dee2e6;"></i>
            @endif
        </div>
        <div class="card-body p-2">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h6 class="card-title mb-0 font-weight-bold" style="font-size: 0.9rem; flex: 1;">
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
                <p class="card-text text-muted small mb-2" style="font-size: 0.75rem;">
                    {{ $descripcion }}
                </p>
            @endif
            <small class="text-muted">
                <i class="fas fa-tag mr-1"></i>{{ $categoria->nombre }}
            </small>
        </div>
    </div>
</div>

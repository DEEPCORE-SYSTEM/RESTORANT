@extends('layouts.app')

@section('title')
    @lang('productos.edit_product')
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('productos.edit_product'): {{ $producto->nombre }}</h3>
        </div>
        <form action="{{ route('productos.update', $producto) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-group">
                    <label for="nombre">@lang('productos.name') *</label>
                    <input type="text" class="form-control @error('nombre') is-invalid @enderror" id="nombre"
                        name="nombre" value="{{ old('nombre', $producto->nombre) }}" required>
                    @error('nombre')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="categoria_id">@lang('productos.category') *</label>
                    <select class="form-control @error('categoria_id') is-invalid @enderror" id="categoria_id"
                        name="categoria_id" required>
                        <option value="">@lang('caja.select_category')</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}"
                                {{ old('categoria_id', $producto->categoria_id) == $categoria->id ? 'selected' : '' }}>
                                {{ $categoria->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error('categoria_id')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="area_produccion">@lang('common.production_area')</label>
                    <select class="form-control @error('area_produccion') is-invalid @enderror" id="area_produccion"
                        name="area_produccion">
                        <option value="">@lang('common.use_category_area')</option>
                        <option value="cocina"
                            {{ old('area_produccion', $producto->area_produccion) == 'cocina' ? 'selected' : '' }}>
                            @lang('common.kitchen')</option>
                        <option value="barra"
                            {{ old('area_produccion', $producto->area_produccion) == 'barra' ? 'selected' : '' }}>
                            @lang('common.bar')</option>
                        <option value="sin_area"
                            {{ old('area_produccion', $producto->area_produccion) == 'sin_area' ? 'selected' : '' }}>
                            @lang('common.no_area')</option>
                    </select>
                    <small class="form-text text-muted">
                        @lang('productos.define_area_command')
                    </small>
                    @error('area_produccion')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="descripcion">@lang('productos.description')</label>
                    <textarea class="form-control @error('descripcion') is-invalid @enderror" id="descripcion" name="descripcion"
                        rows="3">{{ old('descripcion', $producto->descripcion) }}</textarea>
                    @error('descripcion')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="imagen">@lang('productos.image')</label>
                    @if ($producto->imagen)
                        <div class="mb-2">
                            <img src="{{ str_starts_with($producto->imagen, 'data:') ? $producto->imagen : asset($producto->imagen) }}"
                                alt="{{ $producto->nombre }}" style="max-width: 200px; max-height: 200px;"
                                class="img-thumbnail"
                                onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'14\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3EImagen no disponible%3C/text%3E%3C/svg%3E';">
                        </div>
                    @endif
                    <div class="custom-file">
                        <input type="file" class="custom-file-input @error('imagen') is-invalid @enderror" id="imagen"
                            name="imagen"
                            accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml,image/bmp,image/x-icon"
                            onchange="previewImage(this, 'previewImagen')">
                        <label class="custom-file-label" for="imagen">
                            {{ $producto->imagen ? __('common.change_image') : __('caja.select_image') }}
                        </label>
                        @error('imagen')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                    <small class="form-text text-muted">@lang('common.allowed_formats')</small>
                    <div class="mt-2">
                        <img id="previewImagen" src="#" alt="@lang('common.preview')"
                            style="max-width: 200px; max-height: 200px; display: none;" class="img-thumbnail">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="precio">@lang('productos.price') *</label>
                            <input type="number" step="any" min="0"
                                class="form-control @error('precio') is-invalid @enderror" id="precio" name="precio"
                                value="{{ old('precio', $producto->precio) }}" required>
                            @error('precio')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="tiempo_preparacion">@lang('productos.preparation_time') (@lang('caja.minutes'))</label>
                            <input type="number" step="any" min="0" class="form-control" id="tiempo_preparacion"
                                name="tiempo_preparacion"
                                value="{{ old('tiempo_preparacion', $producto->tiempo_preparacion) }}">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="mb-1 d-block">@lang('common.sale_configuration')</label>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="activo" name="activo" value="1"
                            {{ old('activo', $producto->activo) ? 'checked' : '' }}>
                        <label class="form-check-label" for="activo">
                            @lang('caja.enable_product')
                        </label>
                    </div>
                    <div class="form-check mt-1">
                        <input type="checkbox" class="form-check-input" id="es_para_venta" name="es_para_venta"
                            value="1" {{ old('es_para_venta', $producto->es_para_venta) ? 'checked' : '' }}>
                        <label class="form-check-label" for="es_para_venta">
                            @lang('caja.product_for_sale_pos_menu')
                        </label>
                    </div>
                    <div class="form-check mt-1">
                        <input type="checkbox" class="form-check-input" id="controlar_stock" name="controlar_stock"
                            value="1" {{ old('controlar_stock', $producto->controlar_stock) ? 'checked' : '' }}>
                        <label class="form-check-label" for="controlar_stock">
                            @lang('productos.stock_control_sale_requires')
                        </label>
                    </div>
                    <small class="form-text text-muted mt-1">
                        @lang('productos.for_dishes_always_sold')
                        "@lang('productos.stock_control_sale')". @lang('productos.for_ingredients_only')
                        "@lang('productos.is_product_for_sale')".
                    </small>
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ route('productos.index') }}" class="btn btn-default">@lang('caja.cancel')</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i>
                    @lang('common.update')
                </button>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    <script>
        function previewImage(input, previewId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById(previewId).src = e.target.result;
                    document.getElementById(previewId).style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }


        document.querySelectorAll('.custom-file-input').forEach(function(input) {
            input.addEventListener('change', function() {
                const label = this.nextElementSibling;
                label.textContent = this.files[0] ? this.files[0].name : label.getAttribute(
                    'data-original') || '@lang('caja.select_image')';
            });
        });
    </script>
@endsection

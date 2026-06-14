@php
    $nombreId = $nombreId ?? 'nombre_modal';
    $descripcionId = $descripcionId ?? 'descripcion_modal';
    $ordenId = $ordenId ?? 'orden_modal';
    $activaId = $activaId ?? 'activa_modal';
    $nombreValue = old('nombre', isset($categoria) ? $categoria->nombre : '');
    $descripcionValue = old('descripcion', isset($categoria) ? $categoria->descripcion : '');
    $ordenValue = old('orden', isset($categoria) ? $categoria->orden : 0);
    $activaChecked = old('activa', isset($categoria) ? $categoria->activa : true);
@endphp

<div class="form-group">
    <label for="{{ $nombreId }}">@lang('common.name') <span class="text-danger">*</span></label>
    <input type="text" class="form-control @error('nombre') is-invalid @enderror" id="{{ $nombreId }}" name="nombre"
        value="{{ $nombreValue }}" required>
    @error('nombre')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="{{ $descripcionId }}">@lang('categorias.description')</label>
    <textarea class="form-control @error('descripcion') is-invalid @enderror" id="{{ $descripcionId }}" name="descripcion"
        rows="3">{{ $descripcionValue }}</textarea>
    @error('descripcion')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="{{ $ordenId }}">@lang('categorias.order')</label>
    <input type="number" step="any" min="0" class="form-control" id="{{ $ordenId }}" name="orden"
        value="{{ $ordenValue }}">
    <small class="form-text text-muted">@lang('categorias.order_help')</small>
</div>

<div class="form-group mb-0">
    <div class="form-check">
        <input type="checkbox" class="form-check-input" id="{{ $activaId }}" name="activa" value="1"
            {{ $activaChecked ? 'checked' : '' }}>
        <label class="form-check-label" for="{{ $activaId }}">@lang('common.active')</label>
    </div>
</div>

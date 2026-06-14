@extends('layouts.app')

@section('title')
    @lang('inventario.new_inventory')
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('inventario.new_inventory')</h3>
        </div>
        <form action="{{ route('inventario.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="form-group">
                    <label for="producto_id">@lang('inventario.product') *</label>
                    <select name="producto_id" id="producto_id"
                        class="form-control @error('producto_id') is-invalid @enderror" required>
                        <option value="">@lang('caja.select_product')</option>
                        @foreach ($productos as $prod)
                            <option value="{{ $prod->id }}"
                                {{ $producto && $producto->id == $prod->id ? 'selected' : '' }}>
                                {{ $prod->nombre }} ({{ $prod->categoria->nombre }})
                            </option>
                        @endforeach
                    </select>
                    @error('producto_id')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="stock_actual">@lang('inventario.current_stock') *</label>
                    <input type="number" step="any" min="0" name="stock_actual" id="stock_actual"
                        class="form-control @error('stock_actual') is-invalid @enderror"
                        value="{{ old('stock_actual', 0) }}" required>
                    @error('stock_actual')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="stock_minimo">@lang('inventario.min_stock') *</label>
                    <input type="number" step="any" min="0" name="stock_minimo" id="stock_minimo"
                        class="form-control @error('stock_minimo') is-invalid @enderror"
                        value="{{ old('stock_minimo', 0) }}" required>
                    @error('stock_minimo')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="unidad_medida">@lang('caja.measurement_unit') *</label>
                    <select name="unidad_medida" id="unidad_medida"
                        class="form-control @error('unidad_medida') is-invalid @enderror" required>
                        <option value="unidad" {{ old('unidad_medida') == 'unidad' ? 'selected' : '' }}>@lang('common.unit')
                        </option>
                        <option value="kg" {{ old('unidad_medida') == 'kg' ? 'selected' : '' }}>@lang('common.kilogram')
                        </option>
                        <option value="litro" {{ old('unidad_medida') == 'litro' ? 'selected' : '' }}>@lang('common.liter')
                        </option>
                        <option value="gramo" {{ old('unidad_medida') == 'gramo' ? 'selected' : '' }}>@lang('common.gram')
                        </option>
                        <option value="ml" {{ old('unidad_medida') == 'ml' ? 'selected' : '' }}>@lang('common.milliliter')
                        </option>
                    </select>
                    @error('unidad_medida')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i>@lang('common.save')
                </button>
                <a href="{{ route('inventario.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times mr-1"></i>@lang('caja.cancel')
                </a>
            </div>
        </form>
    </div>
@endsection

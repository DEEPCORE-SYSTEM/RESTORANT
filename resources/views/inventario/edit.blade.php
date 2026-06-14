@extends('layouts.app')

@section('title')
    @lang('inventario.edit_inventory')
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('caja.edit_inventory') - {{ $inventario->producto->nombre }}</h3>
        </div>
        <form action="{{ route('inventario.update', $inventario) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="stock_actual">@lang('inventario.current_stock') *</label>
                            <input type="number" step="any" min="0" name="stock_actual" id="stock_actual"
                                class="form-control @error('stock_actual') is-invalid @enderror"
                                value="{{ old('stock_actual', $inventario->stock_actual) }}" required>
                            @error('stock_actual')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="stock_minimo">@lang('inventario.min_stock') *</label>
                            <input type="number" step="any" min="0" name="stock_minimo" id="stock_minimo"
                                class="form-control @error('stock_minimo') is-invalid @enderror"
                                value="{{ old('stock_minimo', $inventario->stock_minimo) }}" required>
                            @error('stock_minimo')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="unidad_medida">@lang('caja.measurement_unit') *</label>
                    <select name="unidad_medida" id="unidad_medida"
                        class="form-control @error('unidad_medida') is-invalid @enderror" required>
                        <option value="unidad"
                            {{ old('unidad_medida', $inventario->unidad_medida) == 'unidad' ? 'selected' : '' }}>
                            @lang('common.unit')
                        </option>
                        <option value="kg"
                            {{ old('unidad_medida', $inventario->unidad_medida) == 'kg' ? 'selected' : '' }}>
                            @lang('common.kilogram')
                        </option>
                        <option value="litro"
                            {{ old('unidad_medida', $inventario->unidad_medida) == 'litro' ? 'selected' : '' }}>
                            @lang('common.liter')
                        </option>
                        <option value="gramo"
                            {{ old('unidad_medida', $inventario->unidad_medida) == 'gramo' ? 'selected' : '' }}>
                            @lang('common.gram')
                        </option>
                        <option value="ml"
                            {{ old('unidad_medida', $inventario->unidad_medida) == 'ml' ? 'selected' : '' }}>
                            @lang('common.milliliter')
                        </option>
                    </select>
                    @error('unidad_medida')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <hr>
                <h5 class="mb-3">@lang('caja.register_movement')</h5>

                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="tipo_movimiento">@lang('common.type')</label>
                            <select name="tipo_movimiento" id="tipo_movimiento" class="form-control">
                                <option value="">@lang('common.select')</option>
                                <option value="entrada" {{ old('tipo_movimiento') == 'entrada' ? 'selected' : '' }}>
                                    @lang('caja.entry')
                                </option>
                                <option value="salida" {{ old('tipo_movimiento') == 'salida' ? 'selected' : '' }}>
                                    @lang('caja.exit')
                                </option>
                                <option value="ajuste" {{ old('tipo_movimiento') == 'ajuste' ? 'selected' : '' }}>
                                    @lang('caja.adjustment')
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="cantidad_movimiento">@lang('common.quantity_label')</label>
                            <input type="number" step="any" min="0" name="cantidad_movimiento"
                                id="cantidad_movimiento" class="form-control" value="{{ old('cantidad_movimiento') }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="motivo_movimiento">@lang('common.reason_label')</label>
                            <input type="text" name="motivo_movimiento" id="motivo_movimiento" class="form-control"
                                value="{{ old('motivo_movimiento') }}" placeholder="@lang('common.movement_example')">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="observaciones_movimiento">@lang('caja.observations')</label>
                    <textarea name="observaciones_movimiento" id="observaciones_movimiento" class="form-control" rows="2">{{ old('observaciones_movimiento') }}</textarea>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i>@lang('common.save_changes')
                </button>
                <a href="{{ route('inventario.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times mr-1"></i>@lang('caja.cancel')
                </a>
            </div>
        </form>
    </div>

    @if ($movimientos->count() > 0)
        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title">@lang('caja.last_movements')</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>@lang('common.date_label')</th>
                            <th>@lang('caja.type_label')</th>
                            <th>@lang('common.quantity_label_colon')</th>
                            <th>@lang('common.reason_label_colon')</th>
                            <th>@lang('common.user_label')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($movimientos as $movimiento)
                            <tr>
                                <td>{{ $movimiento->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if ($movimiento->tipo == 'entrada')
                                        <span class="badge badge-success">{{ strtoupper($movimiento->tipo) }}</span>
                                    @elseif ($movimiento->tipo == 'salida')
                                        <span class="badge badge-danger">{{ strtoupper($movimiento->tipo) }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ strtoupper($movimiento->tipo) }}</span>
                                    @endif
                                </td>
                                <td>{{ $movimiento->cantidad }} {{ $inventario->unidad_medida }}</td>
                                <td>{{ $movimiento->motivo ?? '-' }}</td>
                                <td>{{ $movimiento->user->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

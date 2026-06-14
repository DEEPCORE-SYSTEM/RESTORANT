@extends('layouts.app')

@section('title')
    @lang('gastos.edit_expense')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-warning">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-edit mr-2"></i>
                        @lang('gastos.edit_expense') #{{ $gasto->id }}
                    </h3>
                </div>
                <form action="{{ route('gastos.update', $gasto) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>@lang('gastos.cash_shift_info'):</strong> #{{ $turnoCaja->id }} -
                            <strong>@lang('gastos.cashier_info'):</strong> {{ $turnoCaja->cajero->name ?? __('common.not_available') }}
                        </div>

                        <div class="form-group">
                            <label for="descripcion">
                                <i class="fas fa-file-alt mr-1"></i>
                                @lang('gastos.description') <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('descripcion') is-invalid @enderror"
                                id="descripcion" name="descripcion" value="{{ old('descripcion', $gasto->descripcion) }}"
                                placeholder="@lang('common.expense_example')" required autofocus>
                            @error('descripcion')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="monto">
                                        <i class="fas fa-dollar-sign mr-1"></i>
                                        @lang('gastos.amount') <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">{{ __('common.currency_symbol') }}</span>
                                        </div>
                                        <input type="number" step="any" min="0"
                                            class="form-control @error('monto') is-invalid @enderror" id="monto"
                                            name="monto" value="{{ old('monto', $gasto->monto) }}" required>
                                    </div>
                                    @error('monto')
                                        <span class="invalid-feedback d-block" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fecha">
                                        <i class="fas fa-calendar mr-1"></i>
                                        @lang('gastos.date') <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" class="form-control @error('fecha') is-invalid @enderror"
                                        id="fecha" name="fecha"
                                        value="{{ old('fecha', $gasto->fecha->format('Y-m-d')) }}" required>
                                    @error('fecha')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="categoria">
                                <i class="fas fa-tags mr-1"></i>
                                @lang('gastos.category')
                            </label>
                            <select class="form-control @error('categoria') is-invalid @enderror" id="categoria"
                                name="categoria">
                                <option value="">@lang('caja.select_category')</option>
                                @foreach ($categorias as $key => $label)
                                    <option value="{{ $key }}"
                                        {{ old('categoria', $gasto->categoria) == $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('categoria')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="observaciones">
                                <i class="fas fa-comment mr-1"></i>
                                @lang('gastos.observations')
                            </label>
                            <textarea class="form-control @error('observaciones') is-invalid @enderror" id="observaciones" name="observaciones"
                                rows="3" placeholder="@lang('caja.additional_observations')">{{ old('observaciones', $gasto->observaciones) }}</textarea>
                            @error('observaciones')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="{{ route('gastos.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times mr-2"></i>
                            @lang('caja.cancel')
                        </a>
                        <button type="submit" class="btn btn-warning float-right">
                            <i class="fas fa-save mr-2"></i>
                            @lang('common.update')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

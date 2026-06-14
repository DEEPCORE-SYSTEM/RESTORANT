@extends('layouts.app')

@section('title')
    @lang('mesas.edit_table')
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('mesas.edit_table'): {{ $mesa->numero }}</h3>
        </div>
        <form action="{{ route('mesas.update', $mesa) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-group">
                    <label for="numero">@lang('mesas.number') *</label>
                    <input type="text" class="form-control @error('numero') is-invalid @enderror" id="numero"
                        name="numero" value="{{ old('numero', $mesa->numero) }}" required>
                    @error('numero')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="capacidad">@lang('common.capacity') *</label>
                    <input type="number" step="any" min="0"
                        class="form-control @error('capacidad') is-invalid @enderror" id="capacidad" name="capacidad"
                        value="{{ old('capacidad', $mesa->capacidad) }}" required>
                    @error('capacidad')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="ubicacion">@lang('common.location')</label>
                    <input type="text" class="form-control @error('ubicacion') is-invalid @enderror" id="ubicacion"
                        name="ubicacion" value="{{ old('ubicacion', $mesa->ubicacion) }}">
                    @error('ubicacion')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="activa" name="activa" value="1"
                            {{ old('activa', $mesa->activa) ? 'checked' : '' }}>
                        <label class="form-check-label" for="activa">
                            @lang('common.active')
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ route('mesas.index') }}" class="btn btn-default">@lang('caja.cancel')</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i>
                    @lang('common.update')
                </button>
            </div>
        </form>
    </div>
@endsection

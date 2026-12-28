@extends('layouts.app')

@section('title')
    @lang('inventario.new_inventory')
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0">@lang('inventario.new_inventory')</h3>
            <a href="{{ route('unidades.index') }}" class="btn btn-outline-info btn-sm">
                <i class="fas fa-balance-scale mr-1"></i>@lang('unidades.manage_units')
            </a>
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
                                {{ old('producto_id', $producto?->id) == $prod->id ? 'selected' : '' }}>
                                {{ $prod->nombre }} ({{ $prod->categoria->nombre }})
                            </option>
                        @endforeach
                    </select>
                    @error('producto_id')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="unidad_medida_id" class="mb-0">@lang('caja.measurement_unit') *</label>
                        <a href="{{ route('unidades.index') }}" class="small">
                            <i class="fas fa-plus-circle mr-1"></i>@lang('unidades.create_edit_units')
                        </a>
                    </div>
                    @php
                        $unidadSeleccionadaId = old('unidad_medida_id', $unidades->firstWhere('codigo', 'unidad')?->id ?? $unidades->first()?->id);
                    @endphp
                    <select name="unidad_medida_id" id="unidad_medida_id"
                        class="form-control @error('unidad_medida_id') is-invalid @enderror @error('unidad_medida') is-invalid @enderror" required>
                        @foreach ($unidades as $unidad)
                            <option value="{{ $unidad->id }}"
                                data-codigo="{{ $unidad->codigo }}"
                                data-abreviatura="{{ $unidad->abreviatura }}"
                                data-permite-decimales="{{ $unidad->permite_decimales ? '1' : '0' }}"
                                data-decimales="{{ $unidad->decimalesEfectivos() }}"
                                data-step="{{ $unidad->pasoInput() }}"
                                {{ (string) $unidadSeleccionadaId === (string) $unidad->id ? 'selected' : '' }}>
                                {{ $unidad->nombre }} ({{ $unidad->abreviatura }}) — {{ $unidad->permite_decimales ? __('unidades.allows_n_dec', ['n' => $unidad->decimalesEfectivos()]) : __('unidades.integers_only') }}
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="unidad_medida" id="unidad_medida_codigo" value="{{ old('unidad_medida', 'unidad') }}">
                    <small class="form-text text-muted" id="unidadFormatoHint"></small>
                    @error('unidad_medida_id')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="stock_actual">@lang('inventario.current_stock') *</label>
                            <div class="input-group">
                                <input type="number" step="1" min="0" name="stock_actual" id="stock_actual"
                                    class="form-control js-unidad-qty @error('stock_actual') is-invalid @enderror"
                                    value="{{ old('stock_actual', 0) }}" required>
                                <div class="input-group-append">
                                    <span class="input-group-text js-unidad-suffix">und</span>
                                </div>
                            </div>
                            @error('stock_actual')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="stock_minimo">@lang('inventario.min_stock') *</label>
                            <div class="input-group">
                                <input type="number" step="1" min="0" name="stock_minimo" id="stock_minimo"
                                    class="form-control js-unidad-qty @error('stock_minimo') is-invalid @enderror"
                                    value="{{ old('stock_minimo', 0) }}" required>
                                <div class="input-group-append">
                                    <span class="input-group-text js-unidad-suffix">und</span>
                                </div>
                            </div>
                            @error('stock_minimo')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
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

@push('scripts')
    <script>
        (function() {
            const selectUnidad = document.getElementById('unidad_medida_id');
            const codigoHidden = document.getElementById('unidad_medida_codigo');
            const hintEl = document.getElementById('unidadFormatoHint');
            const qtyInputs = Array.from(document.querySelectorAll('.js-unidad-qty'));
            const suffixes = Array.from(document.querySelectorAll('.js-unidad-suffix'));

            function aplicarReglasUnidad() {
                if (!selectUnidad) return;
                const opt = selectUnidad.options[selectUnidad.selectedIndex];
                if (!opt) return;

                const permiteDec = opt.dataset.permiteDecimales === '1';
                const decimales = Number(opt.dataset.decimales || 0);
                const step = opt.dataset.step || (permiteDec ? '0.01' : '1');
                const abrev = opt.dataset.abreviatura || 'und';
                const codigo = opt.dataset.codigo || 'unidad';

                if (codigoHidden) codigoHidden.value = codigo;
                suffixes.forEach(el => { el.textContent = abrev; });

                qtyInputs.forEach(input => {
                    input.step = step;
                    input.setAttribute('inputmode', permiteDec ? 'decimal' : 'numeric');
                    input.placeholder = permiteDec ? (0).toFixed(decimales || 2) : '0';

                    if (!permiteDec && input.value !== '') {
                        const num = parseFloat(input.value);
                        if (!Number.isNaN(num)) {
                            input.value = String(Math.round(num));
                        }
                    }
                });

                const langInv = {
                    allowsDecimals: @json(__('unidades.allows_decimals')),
                    integersOnly: @json(__('unidades.integers_only')),
                    decimalsHint: @json(__('unidades.decimals_hint')),
                    integersHint: @json(__('unidades.integers_hint'))
                };

                if (hintEl) {
                    hintEl.innerHTML = permiteDec
                        ? `<span class="badge badge-success">${langInv.allowsDecimals}</span> ${langInv.decimalsHint.replace(':n', `<strong>${decimales}</strong>`).replace(':example', `${(1.5).toFixed(decimales)} ${abrev}`)}`
                        : `<span class="badge badge-secondary">${langInv.integersOnly}</span> ${langInv.integersHint.replace(':unit', abrev)}`;
                }
            }

            qtyInputs.forEach(input => {
                input.addEventListener('keydown', function(e) {
                    const opt = selectUnidad?.options[selectUnidad.selectedIndex];
                    const permiteDec = opt?.dataset.permiteDecimales === '1';
                    if (!permiteDec && (e.key === '.' || e.key === ',')) {
                        e.preventDefault();
                    }
                });
            });

            if (selectUnidad) {
                selectUnidad.addEventListener('change', aplicarReglasUnidad);
                aplicarReglasUnidad();
            }
        })();
    </script>
@endpush

@extends('layouts.app')

@section('title', __('unidades.title'))

@section('content')
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0">
                <i class="fas fa-balance-scale mr-2"></i>@lang('unidades.title')
            </h3>
            <div class="card-tools">
                <a href="{{ route('inventario.index') }}" class="btn btn-outline-secondary btn-sm mr-1">
                    <i class="fas fa-warehouse mr-1"></i>@lang('menu.inventory')
                </a>
                @can('editar inventario')
                    <button type="button" class="btn btn-primary btn-sm" id="btnNuevaUnidad">
                        <i class="fas fa-plus mr-1"></i>@lang('unidades.new_unit')
                    </button>
                @endcan
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('unidades.index') }}" class="mb-3">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <input type="text" name="search" class="form-control"
                            placeholder="@lang('unidades.search_placeholder')" value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 mb-2">
                        <select name="permite_decimales" class="form-control" onchange="this.form.submit()">
                            <option value="">@lang('unidades.all_formats')</option>
                            <option value="0" {{ request('permite_decimales') === '0' ? 'selected' : '' }}>@lang('unidades.integers_only_no_decimals')</option>
                            <option value="1" {{ request('permite_decimales') === '1' ? 'selected' : '' }}>@lang('unidades.allows_decimals')</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <select name="estado" class="form-control" onchange="this.form.submit()">
                            <option value="">@lang('caja.all_states')</option>
                            <option value="activa" {{ request('estado') === 'activa' ? 'selected' : '' }}>@lang('unidades.active_plural')</option>
                            <option value="inactiva" {{ request('estado') === 'inactiva' ? 'selected' : '' }}>@lang('unidades.inactive_plural')</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 d-flex">
                        <button type="submit" class="btn btn-primary mr-1 flex-fill">
                            <i class="fas fa-search"></i>
                        </button>
                        <a href="{{ route('unidades.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                        </a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>@lang('common.name')</th>
                            <th>@lang('unidades.abbreviation')</th>
                            <th>@lang('unidades.code')</th>
                            <th>@lang('unidades.decimals')</th>
                            <th>@lang('unidades.preview')</th>
                            <th>@lang('unidades.in_inventory')</th>
                            <th>@lang('common.status')</th>
                            @can('editar inventario')
                                <th>@lang('productos.actions')</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unidades as $unidad)
                            <tr>
                                <td class="font-weight-bold">{{ $unidad->nombre }}</td>
                                <td><span class="badge badge-info">{{ $unidad->abreviatura }}</span></td>
                                <td><code>{{ $unidad->codigo }}</code></td>
                                <td>
                                    @if ($unidad->permite_decimales)
                                        <span class="badge badge-success">
                                            <i class="fas fa-check mr-1"></i>@lang('common.yes') ({{ $unidad->decimalesEfectivos() }} @lang('unidades.dec_short'))
                                        </span>
                                    @else
                                        <span class="badge badge-secondary">
                                            <i class="fas fa-ban mr-1"></i>@lang('common.no') (@lang('unidades.integers_only_lower'))
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-muted small">
                                        {{ $unidad->permite_decimales ? $unidad->formatearCantidad(1.5) : '15' }} {{ $unidad->abreviatura }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-light border">{{ $unidad->inventarios_count }}</span>
                                </td>
                                <td>
                                    @if ($unidad->activa)
                                        <span class="badge badge-success">@lang('unidades.active_singular')</span>
                                    @else
                                        <span class="badge badge-secondary">@lang('unidades.inactive_singular')</span>
                                    @endif
                                </td>
                                @can('editar inventario')
                                    <td>
                                        <button type="button" class="btn btn-info btn-sm btn-editar-unidad"
                                            data-id="{{ $unidad->id }}"
                                            data-nombre="{{ $unidad->nombre }}"
                                            data-abreviatura="{{ $unidad->abreviatura }}"
                                            data-codigo="{{ $unidad->codigo }}"
                                            data-permite-decimales="{{ $unidad->permite_decimales ? '1' : '0' }}"
                                            data-decimales="{{ $unidad->decimalesEfectivos() ?: 2 }}"
                                            data-activa="{{ $unidad->activa ? '1' : '0' }}"
                                            data-update-url="{{ route('unidades.update', $unidad) }}"
                                            title="@lang('common.edit')">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        @can('eliminar inventario')
                                            @if ($unidad->inventarios_count === 0)
                                                <form action="{{ route('unidades.destroy', $unidad) }}" method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm({{ json_encode(__('unidades.delete_confirm', ['name' => $unidad->nombre])) }});">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" title="@lang('common.delete')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    @lang('unidades.no_units')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $unidades->links() }}
        </div>
    </div>

    @can('editar inventario')
        <div class="modal fade" id="modalUnidadForm" tabindex="-1" role="dialog" aria-labelledby="modalUnidadTitle"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form id="formUnidadMedida" method="POST" action="{{ route('unidades.store') }}">
                        @csrf
                        <input type="hidden" name="_method" id="unidadFormMethod" value="POST">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title" id="modalUnidadTitle">
                                <i class="fas fa-balance-scale mr-2"></i>@lang('unidades.new_unit_modal')
                            </h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="@lang('common.close')">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="unidad_nombre">@lang('common.name') *</label>
                                <input type="text" class="form-control" id="unidad_nombre" name="nombre"
                                    placeholder="@lang('unidades.name_placeholder')" required maxlength="80">
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="unidad_abreviatura">@lang('unidades.abbreviation') *</label>
                                        <input type="text" class="form-control" id="unidad_abreviatura" name="abreviatura"
                                            placeholder="@lang('unidades.abbreviation_placeholder')" required maxlength="20">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="unidad_codigo">@lang('unidades.internal_code')</label>
                                        <input type="text" class="form-control" id="unidad_codigo" name="codigo"
                                            placeholder="@lang('unidades.code_placeholder')" maxlength="30">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group p-3 bg-light rounded border">
                                <input type="hidden" name="permite_decimales" value="0">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="unidad_permite_decimales"
                                        name="permite_decimales" value="1">
                                    <label class="custom-control-label font-weight-bold" for="unidad_permite_decimales">
                                        @lang('unidades.allow_decimals_label')
                                    </label>
                                </div>
                                <small class="form-text text-muted" id="unidadDecimalesHelp">
                                    @lang('unidades.allow_decimals_help')
                                </small>

                                <div id="grupoCantidadDecimales" class="mt-3" style="display: none;">
                                    <label for="unidad_decimales">@lang('unidades.decimal_count')</label>
                                    <select name="decimales" id="unidad_decimales" class="form-control form-control-sm">
                                        <option value="1">@lang('unidades.decimal_1')</option>
                                        <option value="2" selected>@lang('unidades.decimal_2')</option>
                                        <option value="3">@lang('unidades.decimal_3')</option>
                                    </select>
                                </div>

                                <div class="mt-2 pt-2 border-top small">
                                    <span class="text-muted">@lang('unidades.inventory_preview'):</span>
                                    <strong class="text-primary ml-1" id="unidadPreviewValor">15 und</strong>
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <input type="hidden" name="activa" value="0">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="unidad_activa"
                                        name="activa" value="1" checked>
                                    <label class="custom-control-label" for="unidad_activa">@lang('unidades.active_unit')</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('caja.cancel')</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i>@lang('common.save')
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
        (function() {
            const storeUrl = '{{ route('unidades.store') }}';
            const form = document.getElementById('formUnidadMedida');
            const methodInput = document.getElementById('unidadFormMethod');
            const titleEl = document.getElementById('modalUnidadTitle');
            const nombreInput = document.getElementById('unidad_nombre');
            const abrevInput = document.getElementById('unidad_abreviatura');
            const codigoInput = document.getElementById('unidad_codigo');
            const permiteCheck = document.getElementById('unidad_permite_decimales');
            const grupoDecimales = document.getElementById('grupoCantidadDecimales');
            const decimalesSelect = document.getElementById('unidad_decimales');
            const activaCheck = document.getElementById('unidad_activa');
            const previewEl = document.getElementById('unidadPreviewValor');

            const langUnidades = {
                integersOnlyLower: @json(__('unidades.integers_only_lower')),
                decimalsLower: @json(__('unidades.decimals_lower')),
                newUnitModal: @json(__('unidades.new_unit_modal')),
                editUnitModal: @json(__('unidades.edit_unit_modal'))
            };

            function actualizarPreview() {
                if (!permiteCheck || !grupoDecimales || !previewEl) return;
                const permite = permiteCheck.checked;
                grupoDecimales.style.display = permite ? 'block' : 'none';

                const abrev = (abrevInput?.value || 'und').trim() || 'und';
                if (!permite) {
                    previewEl.textContent = `15 ${abrev} (${langUnidades.integersOnlyLower})`;
                } else {
                    const dec = Number(decimalesSelect?.value || 2);
                    const ejemplo = (1.5).toFixed(dec);
                    previewEl.textContent = `${ejemplo} ${abrev} (${dec} ${langUnidades.decimalsLower})`;
                }
            }

            if (permiteCheck) permiteCheck.addEventListener('change', actualizarPreview);
            if (decimalesSelect) decimalesSelect.addEventListener('change', actualizarPreview);
            if (abrevInput) abrevInput.addEventListener('input', actualizarPreview);

            const btnNueva = document.getElementById('btnNuevaUnidad');
            if (btnNueva) {
                btnNueva.addEventListener('click', function() {
                    form.action = storeUrl;
                    methodInput.value = 'POST';
                    titleEl.innerHTML = '<i class="fas fa-balance-scale mr-2"></i>' + langUnidades.newUnitModal;
                    nombreInput.value = '';
                    abrevInput.value = '';
                    codigoInput.value = '';
                    permiteCheck.checked = false;
                    decimalesSelect.value = '2';
                    activaCheck.checked = true;
                    actualizarPreview();
                    $('#modalUnidadForm').modal('show');
                });
            }

            document.querySelectorAll('.btn-editar-unidad').forEach((btn) => {
                btn.addEventListener('click', function() {
                    form.action = btn.dataset.updateUrl;
                    methodInput.value = 'PUT';
                    titleEl.innerHTML = '<i class="fas fa-edit mr-2"></i>' + langUnidades.editUnitModal;
                    nombreInput.value = btn.dataset.nombre || '';
                    abrevInput.value = btn.dataset.abreviatura || '';
                    codigoInput.value = btn.dataset.codigo || '';
                    permiteCheck.checked = btn.dataset.permiteDecimales === '1';
                    decimalesSelect.value = btn.dataset.decimales || '2';
                    activaCheck.checked = btn.dataset.activa === '1';
                    actualizarPreview();
                    $('#modalUnidadForm').modal('show');
                });
            });

            actualizarPreview();
        })();
    </script>
@endpush

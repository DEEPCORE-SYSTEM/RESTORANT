@extends('layouts.app')

@section('title', 'Unidades de Medida')

@section('content')
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0">
                <i class="fas fa-balance-scale mr-2"></i>Unidades de Medida
            </h3>
            <div class="card-tools">
                <a href="{{ route('inventario.index') }}" class="btn btn-outline-secondary btn-sm mr-1">
                    <i class="fas fa-warehouse mr-1"></i>@lang('menu.inventory')
                </a>
                @can('editar inventario')
                    <button type="button" class="btn btn-primary btn-sm" id="btnNuevaUnidad">
                        <i class="fas fa-plus mr-1"></i>Nueva Unidad
                    </button>
                @endcan
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('unidades.index') }}" class="mb-3">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <input type="text" name="search" class="form-control"
                            placeholder="Buscar por nombre, abreviatura o código..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 mb-2">
                        <select name="permite_decimales" class="form-control" onchange="this.form.submit()">
                            <option value="">Todos los formatos</option>
                            <option value="0" {{ request('permite_decimales') === '0' ? 'selected' : '' }}>Solo enteros (sin decimales)</option>
                            <option value="1" {{ request('permite_decimales') === '1' ? 'selected' : '' }}>Permite decimales</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <select name="estado" class="form-control" onchange="this.form.submit()">
                            <option value="">@lang('caja.all_states')</option>
                            <option value="activa" {{ request('estado') === 'activa' ? 'selected' : '' }}>Activas</option>
                            <option value="inactiva" {{ request('estado') === 'inactiva' ? 'selected' : '' }}>Inactivas</option>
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
                            <th>Nombre</th>
                            <th>Abreviatura</th>
                            <th>Código</th>
                            <th>Decimales</th>
                            <th>Vista previa</th>
                            <th>En inventario</th>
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
                                            <i class="fas fa-check mr-1"></i>Sí ({{ $unidad->decimalesEfectivos() }} dec.)
                                        </span>
                                    @else
                                        <span class="badge badge-secondary">
                                            <i class="fas fa-ban mr-1"></i>No (solo enteros)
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
                                        <span class="badge badge-success">Activa</span>
                                    @else
                                        <span class="badge badge-secondary">Inactiva</span>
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
                                            title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        @can('eliminar inventario')
                                            @if ($unidad->inventarios_count === 0)
                                                <form action="{{ route('unidades.destroy', $unidad) }}" method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm('¿Eliminar la unidad {{ $unidad->nombre }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Eliminar">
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
                                    No hay unidades de medida registradas.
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
                                <i class="fas fa-balance-scale mr-2"></i>Nueva Unidad de Medida
                            </h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="unidad_nombre">Nombre *</label>
                                <input type="text" class="form-control" id="unidad_nombre" name="nombre"
                                    placeholder="Ej: Unidad, Kilogramo, Litro, Metro, Caja" required maxlength="80">
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="unidad_abreviatura">Abreviatura *</label>
                                        <input type="text" class="form-control" id="unidad_abreviatura" name="abreviatura"
                                            placeholder="Ej: und, kg, L, m, cja" required maxlength="20">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="unidad_codigo">Código interno</label>
                                        <input type="text" class="form-control" id="unidad_codigo" name="codigo"
                                            placeholder="Automático si se deja vacío" maxlength="30">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group p-3 bg-light rounded border">
                                <input type="hidden" name="permite_decimales" value="0">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="unidad_permite_decimales"
                                        name="permite_decimales" value="1">
                                    <label class="custom-control-label font-weight-bold" for="unidad_permite_decimales">
                                        Permitir decimales (fracciones)
                                    </label>
                                </div>
                                <small class="form-text text-muted" id="unidadDecimalesHelp">
                                    Desactivado para unidades enteras (ej: 1, 2, 15 und). Actívalo para kg, litros, metros, etc.
                                </small>

                                <div id="grupoCantidadDecimales" class="mt-3" style="display: none;">
                                    <label for="unidad_decimales">Cantidad de decimales</label>
                                    <select name="decimales" id="unidad_decimales" class="form-control form-control-sm">
                                        <option value="1">1 decimal (ej: 1.5)</option>
                                        <option value="2" selected>2 decimales (ej: 1.50)</option>
                                        <option value="3">3 decimales (ej: 1.250)</option>
                                    </select>
                                </div>

                                <div class="mt-2 pt-2 border-top small">
                                    <span class="text-muted">Vista previa en inventario:</span>
                                    <strong class="text-primary ml-1" id="unidadPreviewValor">15 und</strong>
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <input type="hidden" name="activa" value="0">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="unidad_activa"
                                        name="activa" value="1" checked>
                                    <label class="custom-control-label" for="unidad_activa">Unidad activa</label>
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

            function actualizarPreview() {
                if (!permiteCheck || !grupoDecimales || !previewEl) return;
                const permite = permiteCheck.checked;
                grupoDecimales.style.display = permite ? 'block' : 'none';

                const abrev = (abrevInput?.value || 'und').trim() || 'und';
                if (!permite) {
                    previewEl.textContent = `15 ${abrev} (solo enteros)`;
                } else {
                    const dec = Number(decimalesSelect?.value || 2);
                    const ejemplo = (1.5).toFixed(dec);
                    previewEl.textContent = `${ejemplo} ${abrev} (${dec} decimales)`;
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
                    titleEl.innerHTML = '<i class="fas fa-balance-scale mr-2"></i>Nueva Unidad de Medida';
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
                    titleEl.innerHTML = '<i class="fas fa-edit mr-2"></i>Editar Unidad de Medida';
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

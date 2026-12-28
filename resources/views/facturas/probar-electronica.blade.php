@extends('layouts.app')

@section('title')
    @lang('facturas.test_electronic_title')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-file-invoice mr-2"></i>
                        @lang('facturas.test_electronic_greenter')
                    </h3>
                </div>
                <div class="card-body">
                    {{-- Estado de la configuración --}}
                    <div class="alert alert-{{ $configuracion['configuracion_ok'] ? 'success' : 'warning' }} mb-4">
                        <h5><i
                                class="icon fas fa-{{ $configuracion['configuracion_ok'] ? 'check' : 'exclamation-triangle' }}"></i>
                            @lang('facturas.config_status')</h5>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td width="200"><strong>@lang('facturas.enabled'):</strong></td>
                                <td>
                                    @if ($configuracion['habilitado'])
                                        <span class="badge badge-success">@lang('common.yes')</span>
                                    @else
                                        <span class="badge badge-danger">@lang('common.no')</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>@lang('facturas.mode'):</strong></td>
                                <td>
                                    @if ($configuracion['modo_pruebas'])
                                        <span class="badge badge-info">@lang('facturas.mode_beta')</span>
                                    @else
                                        <span class="badge badge-primary">@lang('facturas.mode_production')</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>@lang('facturas.certificate'):</strong></td>
                                <td>
                                    @if ($configuracion['certificado_existe'])
                                        <span class="badge badge-success">✓ @lang('facturas.exists')</span>
                                        <small class="text-muted ml-2">
                                            @if ($configuracion['modo_pruebas'] && empty($configuracion['ruta_certificado']))
                                                @lang('facturas.default_test_certificate')
                                            @else
                                                {{ $configuracion['ruta_certificado'] }}
                                            @endif
                                        </small>
                                    @else
                                        <span class="badge badge-danger">✗ @lang('facturas.not_found')</span>
                                        @if ($configuracion['modo_pruebas'])
                                            <small class="text-muted d-block mt-1">
                                                <i class="fas fa-info-circle"></i>
                                                @lang('facturas.test_certificate_hint')
                                            </small>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>@lang('facturas.credentials'):</strong></td>
                                <td>
                                    @if ($configuracion['credenciales_completas'])
                                        <span class="badge badge-success">✓ @lang('facturas.complete')</span>
                                        <small class="text-muted ml-2">RUC: {{ $configuracion['ruc'] }}</small>
                                    @else
                                        <span class="badge badge-danger">✗ @lang('facturas.incomplete')</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        @if (!$configuracion['configuracion_ok'])
                            <hr>
                            <p class="mb-0">
                                <small>
                                    <i class="fas fa-info-circle"></i>
                                    @lang('facturas.configure_greenter_in')
                                    <a href="{{ route('configuracion.index') }}">@lang('menu.configuration')</a>
                                </small>
                            </p>
                        @endif
                    </div>

                    {{-- Mensajes de resultado --}}
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            <h5><i class="icon fas fa-check"></i> @lang('common.success')</h5>
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="@lang('common.close')">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            <h5><i class="icon fas fa-ban"></i> @lang('common.error')</h5>
                            {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="@lang('common.close')">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    {{-- Resultado detallado --}}
                    @if (session('resultado'))
                        @php
                            $resultado = session('resultado');
                        @endphp
                        <div class="card card-{{ $resultado['exito'] ? 'success' : 'danger' }} collapsed-card mb-4">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-{{ $resultado['exito'] ? 'check-circle' : 'times-circle' }} mr-2"></i>
                                    @lang('facturas.detailed_result')
                                </h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info mb-3">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    <strong>⚠️ @lang('facturas.authenticity_check'):</strong> @lang('facturas.authenticity_check_desc')
                                    <code>storage/app/facturas_electronicas/</code>.
                                    <br><small>@lang('facturas.verify_cdr_cmd'): <code>php artisan
                                            greenter:verificar-cdr {{ $factura->id ?? 'ID' }}</code></small>
                                </div>

                                <table class="table table-bordered">
                                    <tr>
                                        <th width="200">@lang('common.status')</th>
                                        <td>
                                            <span class="badge badge-{{ $resultado['exito'] ? 'success' : 'danger' }}">
                                                {{ __('facturas.status_' . ($resultado['estado'] ?? 'pendiente')) !== 'facturas.status_' . ($resultado['estado'] ?? 'pendiente') ? __('facturas.status_' . ($resultado['estado'] ?? 'pendiente')) : ucfirst($resultado['estado']) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @if (isset($resultado['codigo_cdr']))
                                        <tr>
                                            <th>@lang('facturas.cdr_code')</th>
                                            <td>
                                                <code>{{ $resultado['codigo_cdr'] }}</code>
                                                @if ($resultado['codigo_cdr'] === 0)
                                                    <span class="badge badge-success ml-2">✅ @lang('facturas.accepted_by_sunat')</span>
                                                @elseif($resultado['codigo_cdr'] >= 2000 && $resultado['codigo_cdr'] <= 3999)
                                                    <span class="badge badge-danger ml-2">❌ @lang('facturas.rejected_by_sunat')</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                    @if (isset($resultado['descripcion_cdr']))
                                        <tr>
                                            <th>@lang('facturas.cdr_description')</th>
                                            <td>{{ $resultado['descripcion_cdr'] }}</td>
                                        </tr>
                                    @endif
                                    @if (isset($resultado['cufe']) && $resultado['cufe'])
                                        <tr>
                                            <th>CUFE</th>
                                            <td><code>{{ $resultado['cufe'] }}</code></td>
                                        </tr>
                                    @endif
                                    @if (isset($resultado['mensaje_error']) && $resultado['mensaje_error'])
                                        <tr>
                                            <th>@lang('facturas.error_message')</th>
                                            <td class="text-danger">{{ $resultado['mensaje_error'] }}</td>
                                        </tr>
                                    @endif
                                    @if (isset($resultado['respuesta_completa']['observaciones']) &&
                                            count($resultado['respuesta_completa']['observaciones']) > 0)
                                        <tr>
                                            <th>@lang('caja.observations_label')</th>
                                            <td>
                                                <ul class="mb-0">
                                                    @foreach ($resultado['respuesta_completa']['observaciones'] as $obs)
                                                        <li>
                                                            <strong>[{{ $obs['codigo'] }}]</strong> {{ $obs['mensaje'] }}
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                        </tr>
                                    @endif
                                </table>

                                <div class="mt-3 p-3 bg-light rounded">
                                    <strong><i class="fas fa-file-archive mr-2"></i>@lang('facturas.generated_files'):</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>
                                            <code>{{ $factura->numero_factura ?? __('facturas.number_placeholder') }}.xml</code> - @lang('facturas.signed_xml_desc')
                                        </li>
                                        <li>
                                            <code>R-{{ $factura->numero_factura ?? __('facturas.number_placeholder') }}.zip</code> - @lang('facturas.cdr_zip_desc')
                                        </li>
                                    </ul>
                                    <small class="text-muted d-block mt-2">
                                        <i class="fas fa-folder-open mr-1"></i>
                                        @lang('facturas.location'): <code>storage/app/facturas_electronicas/</code>
                                    </small>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Filtros de búsqueda --}}
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-search mr-2"></i>
                                @lang('facturas.search_invoices')
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="{{ route('facturas.probar-electronica') }}">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>@lang('facturas.search_label')</label>
                                            <input type="text" name="buscar" class="form-control"
                                                value="{{ $buscar ?? '' }}" placeholder="@lang('common.search')...">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>@lang('caja.document_type')</label>
                                            <select name="tipo_documento" class="form-control">
                                                <option value="">@lang('common.all')</option>
                                                <option value="boleta"
                                                    {{ ($tipo_documento ?? '') === 'boleta' ? 'selected' : '' }}>@lang('facturas.receipts')
                                                </option>
                                                <option value="factura"
                                                    {{ ($tipo_documento ?? '') === 'factura' ? 'selected' : '' }}>@lang('facturas.invoices')
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>@lang('facturas.electronic_status')</label>
                                            <select name="estado_electronico" class="form-control">
                                                <option value="">@lang('common.all')</option>
                                                <option value="aceptada"
                                                    {{ ($estado_electronico ?? '') === 'aceptada' ? 'selected' : '' }}>
                                                    @lang('facturas.status_aceptada')</option>
                                                <option value="rechazada"
                                                    {{ ($estado_electronico ?? '') === 'rechazada' ? 'selected' : '' }}>
                                                    @lang('facturas.status_rechazada')</option>
                                                <option value="enviada"
                                                    {{ ($estado_electronico ?? '') === 'enviada' ? 'selected' : '' }}>
                                                    @lang('facturas.status_enviada')</option>
                                                <option value="error"
                                                    {{ ($estado_electronico ?? '') === 'error' ? 'selected' : '' }}>@lang('facturas.status_error')
                                                </option>
                                                <option value="pendiente"
                                                    {{ ($estado_electronico ?? '') === 'pendiente' ? 'selected' : '' }}>
                                                    @lang('facturas.status_pendiente')</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>@lang('common.start_date')</label>
                                            <input type="date" name="fecha_inicio" class="form-control"
                                                value="{{ $fecha_inicio ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>@lang('common.end_date')</label>
                                            <input type="date" name="fecha_fin" class="form-control"
                                                value="{{ $fecha_fin ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <div>
                                                <button type="submit" class="btn btn-primary btn-block">
                                                    <i class="fas fa-search mr-1"></i> @lang('common.search')
                                                </button>
                                                <a href="{{ route('facturas.probar-electronica') }}"
                                                    class="btn btn-secondary btn-block mt-2">
                                                    <i class="fas fa-times mr-1"></i> @lang('facturas.clear_filters')
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Lista de facturas --}}
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h3 class="card-title mb-0">
                                    <i class="fas fa-list mr-2"></i>
                                    @lang('facturas.electronic_invoices_list')
                                    <span class="badge badge-info">{{ $facturas->total() }} @lang('facturas.records')</span>
                                    @if (isset($total_registros) && $total_registros != $facturas->total())
                                        <small class="text-muted">(@lang('facturas.total_in_db'): {{ $total_registros }})</small>
                                    @endif
                                </h3>
                                <a href="{{ route('facturas.probar-electronica') }}" class="btn btn-sm btn-primary">
                                    <i class="fas fa-sync-alt mr-1"></i> @lang('common.refresh')
                                </a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>@lang('facturas.number')</th>
                                            <th>@lang('common.type')</th>
                                            <th>@lang('common.client')</th>
                                            <th>DNI/RUC</th>
                                            <th>@lang('common.total')</th>
                                            <th>@lang('facturas.electronic_status')</th>
                                            <th>@lang('facturas.issue_date')</th>
                                            <th>@lang('facturas.sent_date')</th>
                                            <th>@lang('common.actions')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($facturas as $factura)
                                            <tr>
                                                <td>{{ $factura->id }}</td>
                                                <td><strong>{{ $factura->numero_factura }}</strong></td>
                                                <td>
                                                    @if (str_starts_with($factura->numero_factura, 'B'))
                                                        <span class="badge badge-info">@lang('caja.receipt')</span>
                                                    @else
                                                        <span class="badge badge-primary">@lang('caja.invoice')</span>
                                                    @endif
                                                </td>
                                                <td>{{ $factura->cliente_nombre ?? 'N/A' }}</td>
                                                <td>{{ $factura->cliente_nit ?? '-' }}</td>
                                                <td>S/ {{ number_format($factura->total, 2) }}</td>
                                                <td>
                                                    @if ($factura->facturacion_electronica)
                                                        @if ($factura->estado_electronico === 'aceptada')
                                                            <span class="badge badge-success">
                                                                <i class="fas fa-check-circle mr-1"></i>@lang('facturas.status_aceptada')
                                                            </span>
                                                        @elseif($factura->estado_electronico === 'rechazada')
                                                            <span class="badge badge-danger">
                                                                <i class="fas fa-times-circle mr-1"></i>@lang('facturas.status_rechazada')
                                                            </span>
                                                            @if ($factura->mensaje_error)
                                                                <br><small
                                                                    class="text-danger">{{ Str::limit($factura->mensaje_error, 50) }}</small>
                                                            @endif
                                                        @elseif($factura->estado_electronico === 'error')
                                                            <span class="badge badge-warning">
                                                                <i class="fas fa-exclamation-triangle mr-1"></i>@lang('facturas.status_error')
                                                            </span>
                                                            @if ($factura->mensaje_error)
                                                                <br><small
                                                                    class="text-warning">{{ Str::limit($factura->mensaje_error, 50) }}</small>
                                                            @endif
                                                        @elseif($factura->estado_electronico === 'enviada')
                                                            <span class="badge badge-info">
                                                                <i class="fas fa-paper-plane mr-1"></i>@lang('facturas.status_enviada')
                                                            </span>
                                                        @else
                                                            <span class="badge badge-secondary">
                                                                {{ __('facturas.status_' . ($factura->estado_electronico ?? 'pendiente')) }}
                                                            </span>
                                                        @endif
                                                    @else
                                                        <span class="badge badge-secondary">
                                                            <i class="fas fa-minus-circle mr-1"></i>@lang('facturas.not_issued')
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>{{ $factura->fecha_emision->format('d/m/Y H:i') }}</td>
                                                <td>
                                                    @if ($factura->fecha_envio_electronico)
                                                        {{ $factura->fecha_envio_electronico->format('d/m/Y H:i') }}
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if (
                                                        !$factura->facturacion_electronica ||
                                                            $factura->estado_electronico === 'error' ||
                                                            $factura->estado_electronico === 'rechazada')
                                                        <form
                                                            action="{{ route('facturas.procesar-prueba-electronica', $factura) }}"
                                                            method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="factura_id"
                                                                value="{{ $factura->id }}">
                                                            <button type="submit" class="btn btn-sm btn-primary"
                                                                {{ !$configuracion['configuracion_ok'] ? 'disabled' : '' }}
                                                                onclick="return confirm({{ json_encode(__('facturas.confirm_issue')) }})">
                                                                <i class="fas fa-paper-plane mr-1"></i>
                                                                @lang('facturas.issue')
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="text-muted small">@lang('facturas.already_issued')</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="10" class="text-center text-muted py-4">
                                                    <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                                    @lang('facturas.no_invoices_found')
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            {{-- Paginación --}}
                            @if ($facturas->hasPages())
                                <div class="card-footer">
                                    {{ $facturas->links() }}
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Información adicional --}}

                </div>
            </div>
        </div>
    </div>
@endsection

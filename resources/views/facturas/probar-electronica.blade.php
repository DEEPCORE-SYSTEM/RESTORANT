@extends('layouts.app')

@section('title')
    Probar Facturación Electrónica
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-file-invoice mr-2"></i>
                        Probar Facturación Electrónica con Greenter
                    </h3>
                </div>
                <div class="card-body">
                    {{-- Estado de la configuración --}}
                    <div class="alert alert-{{ $configuracion['configuracion_ok'] ? 'success' : 'warning' }} mb-4">
                        <h5><i
                                class="icon fas fa-{{ $configuracion['configuracion_ok'] ? 'check' : 'exclamation-triangle' }}"></i>
                            Estado de la Configuración</h5>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td width="200"><strong>Habilitado:</strong></td>
                                <td>
                                    @if ($configuracion['habilitado'])
                                        <span class="badge badge-success">Sí</span>
                                    @else
                                        <span class="badge badge-danger">No</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Modo:</strong></td>
                                <td>
                                    @if ($configuracion['modo_pruebas'])
                                        <span class="badge badge-info">Pruebas (BETA)</span>
                                    @else
                                        <span class="badge badge-primary">Producción</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Certificado:</strong></td>
                                <td>
                                    @if ($configuracion['certificado_existe'])
                                        <span class="badge badge-success">✓ Existe</span>
                                        <small class="text-muted ml-2">
                                            @if ($configuracion['modo_pruebas'] && empty($configuracion['ruta_certificado']))
                                                Certificado de prueba (por defecto)
                                            @else
                                                {{ $configuracion['ruta_certificado'] }}
                                            @endif
                                        </small>
                                    @else
                                        <span class="badge badge-danger">✗ No encontrado</span>
                                        @if ($configuracion['modo_pruebas'])
                                            <small class="text-muted d-block mt-1">
                                                <i class="fas fa-info-circle"></i>
                                                En modo pruebas, se usa el certificado de prueba por defecto si está
                                                disponible
                                            </small>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Credenciales:</strong></td>
                                <td>
                                    @if ($configuracion['credenciales_completas'])
                                        <span class="badge badge-success">✓ Completas</span>
                                        <small class="text-muted ml-2">RUC: {{ $configuracion['ruc'] }}</small>
                                    @else
                                        <span class="badge badge-danger">✗ Incompletas</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        @if (!$configuracion['configuracion_ok'])
                            <hr>
                            <p class="mb-0">
                                <small>
                                    <i class="fas fa-info-circle"></i>
                                    Configura las opciones de Greenter en
                                    <a href="{{ route('configuracion.index') }}">Configuración</a>
                                </small>
                            </p>
                        @endif
                    </div>

                    {{-- Mensajes de resultado --}}
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            <h5><i class="icon fas fa-check"></i> Éxito</h5>
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            <h5><i class="icon fas fa-ban"></i> Error</h5>
                            {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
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
                                    Resultado Detallado (Respuesta REAL de SUNAT)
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
                                    <strong>⚠️ Verificación de Autenticidad:</strong> Este resultado proviene directamente
                                    del servidor de SUNAT.
                                    Los archivos XML y CDR se guardan en <code>storage/app/facturas_electronicas/</code> y
                                    pueden ser verificados.
                                    <br><small>Para verificar el CDR completo, ejecuta: <code>php artisan
                                            greenter:verificar-cdr {{ $factura->id ?? 'ID' }}</code></small>
                                </div>

                                <table class="table table-bordered">
                                    <tr>
                                        <th width="200">Estado</th>
                                        <td>
                                            <span class="badge badge-{{ $resultado['exito'] ? 'success' : 'danger' }}">
                                                {{ ucfirst($resultado['estado']) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @if (isset($resultado['codigo_cdr']))
                                        <tr>
                                            <th>Código CDR</th>
                                            <td>
                                                <code>{{ $resultado['codigo_cdr'] }}</code>
                                                @if ($resultado['codigo_cdr'] === 0)
                                                    <span class="badge badge-success ml-2">✅ Aceptada por SUNAT</span>
                                                @elseif($resultado['codigo_cdr'] >= 2000 && $resultado['codigo_cdr'] <= 3999)
                                                    <span class="badge badge-danger ml-2">❌ Rechazada por SUNAT</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                    @if (isset($resultado['descripcion_cdr']))
                                        <tr>
                                            <th>Descripción CDR</th>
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
                                            <th>Mensaje de Error</th>
                                            <td class="text-danger">{{ $resultado['mensaje_error'] }}</td>
                                        </tr>
                                    @endif
                                    @if (isset($resultado['respuesta_completa']['observaciones']) &&
                                            count($resultado['respuesta_completa']['observaciones']) > 0)
                                        <tr>
                                            <th>Observaciones</th>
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
                                    <strong><i class="fas fa-file-archive mr-2"></i>Archivos generados
                                        (verificables):</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>
                                            <code>{{ $factura->numero_factura ?? 'NÚMERO' }}.xml</code> - XML firmado
                                            enviado a SUNAT
                                        </li>
                                        <li>
                                            <code>R-{{ $factura->numero_factura ?? 'NÚMERO' }}.zip</code> - CDR (respuesta
                                            de SUNAT)
                                        </li>
                                    </ul>
                                    <small class="text-muted d-block mt-2">
                                        <i class="fas fa-folder-open mr-1"></i>
                                        Ubicación: <code>storage/app/facturas_electronicas/</code>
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
                                Buscar Facturas/Boletas
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="{{ route('facturas.probar-electronica') }}">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Buscar (Número, Cliente, DNI/RUC)</label>
                                            <input type="text" name="buscar" class="form-control"
                                                value="{{ $buscar ?? '' }}" placeholder="Buscar...">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Tipo de Documento</label>
                                            <select name="tipo_documento" class="form-control">
                                                <option value="">Todos</option>
                                                <option value="boleta"
                                                    {{ ($tipo_documento ?? '') === 'boleta' ? 'selected' : '' }}>Boletas
                                                </option>
                                                <option value="factura"
                                                    {{ ($tipo_documento ?? '') === 'factura' ? 'selected' : '' }}>Facturas
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Estado Electrónico</label>
                                            <select name="estado_electronico" class="form-control">
                                                <option value="">Todos</option>
                                                <option value="aceptada"
                                                    {{ ($estado_electronico ?? '') === 'aceptada' ? 'selected' : '' }}>
                                                    Aceptada</option>
                                                <option value="rechazada"
                                                    {{ ($estado_electronico ?? '') === 'rechazada' ? 'selected' : '' }}>
                                                    Rechazada</option>
                                                <option value="enviada"
                                                    {{ ($estado_electronico ?? '') === 'enviada' ? 'selected' : '' }}>
                                                    Enviada</option>
                                                <option value="error"
                                                    {{ ($estado_electronico ?? '') === 'error' ? 'selected' : '' }}>Error
                                                </option>
                                                <option value="pendiente"
                                                    {{ ($estado_electronico ?? '') === 'pendiente' ? 'selected' : '' }}>
                                                    Pendiente</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Fecha Inicio</label>
                                            <input type="date" name="fecha_inicio" class="form-control"
                                                value="{{ $fecha_inicio ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Fecha Fin</label>
                                            <input type="date" name="fecha_fin" class="form-control"
                                                value="{{ $fecha_fin ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <div>
                                                <button type="submit" class="btn btn-primary btn-block">
                                                    <i class="fas fa-search mr-1"></i> Buscar
                                                </button>
                                                <a href="{{ route('facturas.probar-electronica') }}"
                                                    class="btn btn-secondary btn-block mt-2">
                                                    <i class="fas fa-times mr-1"></i> Limpiar Filtros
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
                                    Facturas y Boletas Electrónicas
                                    <span class="badge badge-info">{{ $facturas->total() }} registros</span>
                                    @if (isset($total_registros) && $total_registros != $facturas->total())
                                        <small class="text-muted">(Total en BD: {{ $total_registros }})</small>
                                    @endif
                                </h3>
                                <a href="{{ route('facturas.probar-electronica') }}" class="btn btn-sm btn-primary">
                                    <i class="fas fa-sync-alt mr-1"></i> Actualizar
                                </a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Número</th>
                                            <th>Tipo</th>
                                            <th>Cliente</th>
                                            <th>DNI/RUC</th>
                                            <th>Total</th>
                                            <th>Estado Electrónico</th>
                                            <th>Fecha Emisión</th>
                                            <th>Fecha Envío</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($facturas as $factura)
                                            <tr>
                                                <td>{{ $factura->id }}</td>
                                                <td><strong>{{ $factura->numero_factura }}</strong></td>
                                                <td>
                                                    @if (str_starts_with($factura->numero_factura, 'B'))
                                                        <span class="badge badge-info">Boleta</span>
                                                    @else
                                                        <span class="badge badge-primary">Factura</span>
                                                    @endif
                                                </td>
                                                <td>{{ $factura->cliente_nombre ?? 'N/A' }}</td>
                                                <td>{{ $factura->cliente_nit ?? '-' }}</td>
                                                <td>S/ {{ number_format($factura->total, 2) }}</td>
                                                <td>
                                                    @if ($factura->facturacion_electronica)
                                                        @if ($factura->estado_electronico === 'aceptada')
                                                            <span class="badge badge-success">
                                                                <i class="fas fa-check-circle mr-1"></i>Aceptada
                                                            </span>
                                                        @elseif($factura->estado_electronico === 'rechazada')
                                                            <span class="badge badge-danger">
                                                                <i class="fas fa-times-circle mr-1"></i>Rechazada
                                                            </span>
                                                            @if ($factura->mensaje_error)
                                                                <br><small
                                                                    class="text-danger">{{ Str::limit($factura->mensaje_error, 50) }}</small>
                                                            @endif
                                                        @elseif($factura->estado_electronico === 'error')
                                                            <span class="badge badge-warning">
                                                                <i class="fas fa-exclamation-triangle mr-1"></i>Error
                                                            </span>
                                                            @if ($factura->mensaje_error)
                                                                <br><small
                                                                    class="text-warning">{{ Str::limit($factura->mensaje_error, 50) }}</small>
                                                            @endif
                                                        @elseif($factura->estado_electronico === 'enviada')
                                                            <span class="badge badge-info">
                                                                <i class="fas fa-paper-plane mr-1"></i>Enviada
                                                            </span>
                                                        @else
                                                            <span class="badge badge-secondary">
                                                                {{ ucfirst($factura->estado_electronico ?? 'Pendiente') }}
                                                            </span>
                                                        @endif
                                                    @else
                                                        <span class="badge badge-secondary">
                                                            <i class="fas fa-minus-circle mr-1"></i>Sin emitir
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
                                                                onclick="return confirm('¿Deseas emitir esta factura/boleta electrónicamente?')">
                                                                <i class="fas fa-paper-plane mr-1"></i>
                                                                Emitir
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="text-muted small">Ya emitida</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="10" class="text-center text-muted py-4">
                                                    <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                                    No se encontraron facturas o boletas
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

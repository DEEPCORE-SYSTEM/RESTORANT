@extends('layouts.app')

@section('title')
    @lang('compras.title')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('compras.list_title')</h3>
            <div class="card-tools">
                <a href="{{ route('compras.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i>
                    @lang('compras.new_purchase')
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="p-3">
                <form method="GET" action="{{ route('compras.index') }}" class="mb-3" id="filtrosForm">
                    <div class="row mb-3">
                        <div class="col-md-3 mb-2">
                            <input type="text" class="form-control auto-submit" name="search"
                                placeholder="@lang('common.search_by_id_document_supplier')" value="{{ request('search') }}">
                        </div>

                        <div class="col-md-3 mb-2">
                            <select class="form-control auto-submit" name="estado">
                                <option value="">@lang('caja.all_states')</option>
                                <option value="pagada" {{ request('estado') === 'pagada' ? 'selected' : '' }}>
                                    @lang('caja.paid_plural')
                                </option>
                                <option value="parcialmente_pagada"
                                    {{ request('estado') === 'parcialmente_pagada' ? 'selected' : '' }}>
                                    @lang('caja.partially_paid')
                                </option>
                                <option value="pendiente" {{ request('estado') === 'pendiente' ? 'selected' : '' }}>
                                    @lang('caja.pending_plural')</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-2">
                            <select class="form-control auto-submit" name="tipo_documento">
                                <option value="">@lang('caja.all_types')</option>
                                <option value="factura" {{ request('tipo_documento') === 'factura' ? 'selected' : '' }}>
                                    @lang('caja.invoice_type')</option>
                                <option value="boleta" {{ request('tipo_documento') === 'boleta' ? 'selected' : '' }}>
                                    @lang('caja.receipt_type')</option>
                                <option value="ticket" {{ request('tipo_documento') === 'ticket' ? 'selected' : '' }}>
                                    @lang('caja.ticket_type')</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <a href="{{ route('compras.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                    </div>

                    <input type="hidden" name="orden" value="{{ request('orden', 'fecha_compra') }}">
                    <input type="hidden" name="direccion" value="{{ request('direccion', 'desc') }}">
                </form>

                <div id="tablaContainer">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>
                                        <a
                                            href="{{ route('compras.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => request('orden') === 'id' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            ID
                                            @if (request('orden') === 'id')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>
                                        <a
                                            href="{{ route('compras.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'fecha_compra', 'direccion' => request('orden') === 'fecha_compra' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('compras.date')
                                            @if (request('orden') === 'fecha_compra')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('compras.supplier')</th>
                                    <th>@lang('compras.document')</th>
                                    <th>@lang('compras.document_type')</th>
                                    <th>
                                        <a
                                            href="{{ route('compras.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'total', 'direccion' => request('orden') === 'total' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('compras.total')
                                            @if (request('orden') === 'total')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('compras.paid')</th>
                                    <th>@lang('compras.owed')</th>
                                    <th>@lang('common.status')</th>
                                    <th>@lang('menu.users')</th>
                                    <th>@lang('productos.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($compras as $compra)
                                    <tr>
                                        <td>{{ $compra->id }}</td>
                                        <td>{{ $compra->fecha_compra->format('d/m/Y') }}</td>
                                        <td>
                                            @if ($compra->proveedor)
                                                <strong>{{ $compra->proveedor->nombre_completo }}</strong>
                                            @else
                                                <span class="text-muted">@lang('caja.no_supplier')</span>
                                            @endif
                                        </td>
                                        <td>{{ $compra->numero_documento ?? '-' }}</td>
                                        <td>
                                            <span class="badge badge-info">{{ ucfirst($compra->tipo_documento) }}</span>
                                        </td>
                                        <td><strong>S/.{{ number_format($compra->total, 2) }}</strong></td>
                                        <td><span
                                                class="text-success">S/.{{ number_format($compra->monto_pagado, 2) }}</span>
                                        </td>
                                        <td>
                                            @if ($compra->monto_adeudado > 0)
                                                <span
                                                    class="text-danger"><strong>S/.{{ number_format($compra->monto_adeudado, 2) }}</strong></span>
                                            @else
                                                <span class="text-muted">S/.0.00</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($compra->estado === 'pagada')
                                                <span class="badge badge-success">@lang('compras.status_paid')</span>
                                            @elseif ($compra->estado === 'parcialmente_pagada')
                                                <span class="badge badge-warning">@lang('compras.status_partial')</span>
                                            @elseif ($compra->estado === 'pendiente')
                                                <span class="badge badge-danger">@lang('compras.status_pending')</span>
                                            @else
                                                <span
                                                    class="badge badge-secondary">{{ ucfirst(str_replace('_', ' ', $compra->estado)) }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $compra->usuario->name ?? '-' }}</td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="{{ route('compras.show', $compra) }}" class="btn btn-info btn-sm"
                                                    title="@lang('common.view')">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if ($compra->estado !== 'pagada')
                                                    <a href="{{ route('compras.edit', $compra) }}"
                                                        class="btn btn-warning btn-sm" title="@lang('common.edit')">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                @endif
                                                @if ($compra->estado !== 'pagada')
                                                    <form action="{{ route('compras.destroy', $compra) }}" method="POST"
                                                        class="d-inline"
                                                        onsubmit="return confirm('{{ __('compras.delete_confirm') }}');">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                                <p class="mb-0">@lang('compras.no_purchases')</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $compras->links() }}
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

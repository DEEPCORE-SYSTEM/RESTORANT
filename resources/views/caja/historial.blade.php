@extends('layouts.app')

@section('title')
    @lang('caja.shift_history')
@endsection

@section('content')

    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-filter mr-2"></i>
                        @lang('common.filters')
                    </h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('caja.historial') }}" class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="fecha_inicio">@lang('common.start_date')</label>
                                <input type="date" name="fecha_inicio" id="fecha_inicio"
                                    value="{{ request('fecha_inicio') }}" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="fecha_fin">@lang('common.end_date')</label>
                                <input type="date" name="fecha_fin" id="fecha_fin" value="{{ request('fecha_fin') }}"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="estado">@lang('common.status')</label>
                                <select name="estado" id="estado" class="form-control">
                                    <option value="">@lang('common.all')</option>
                                    <option value="abierta" {{ request('estado') == 'abierta' ? 'selected' : '' }}>
                                        @lang('caja.open')
                                    </option>
                                    <option value="cerrada" {{ request('estado') == 'cerrada' ? 'selected' : '' }}>
                                        @lang('caja.closed')
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="cajero_id">@lang('gastos.cashier_info')</label>
                                <select name="cajero_id" id="cajero_id" class="form-control">
                                    <option value="">@lang('common.all')</option>
                                    @foreach ($cajeros as $cajero)
                                        <option value="{{ $cajero->id }}"
                                            {{ request('cajero_id') == $cajero->id ? 'selected' : '' }}>
                                            {{ $cajero->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-search mr-1"></i>@lang('common.search')
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-history mr-2"></i>
                        @lang('caja.shifts_list')
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>@lang('caja.opening_date')</th>
                                <th>@lang('gastos.cashier_info')</th>
                                <th>@lang('caja.opening_amount')</th>
                                <th>@lang('caja.total_sales')</th>
                                <th>@lang('caja.total_orders')</th>
                                <th>@lang('caja.close_amount')</th>
                                <th>@lang('caja.difference')</th>
                                <th>@lang('common.status')</th>
                                <th>@lang('productos.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($turnos as $turno)
                                <tr>
                                    <td><strong>#{{ $turno->id }}</strong></td>
                                    <td>{{ $turno->fecha_apertura->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <i class="fas fa-user mr-1"></i>
                                        {{ $turno->cajero->name ?? __('common.not_available') }}
                                    </td>
                                    <td class="text-right">
                                        <strong>S/.{{ number_format($turno->monto_apertura, 2) }}</strong>
                                    </td>
                                    <td class="text-right text-success">
                                        <strong>S/.{{ number_format($turno->total_ventas ?? 0, 2) }}</strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info">{{ $turno->total_pedidos ?? 0 }}</span>
                                    </td>
                                    <td class="text-right">
                                        @if ($turno->monto_cierre)
                                            <strong>S/.{{ number_format($turno->monto_cierre, 2) }}</strong>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @if ($turno->diferencia !== null)
                                            @if ($turno->diferencia == 0)
                                                <span class="badge badge-success">S/.0.00</span>
                                            @elseif($turno->diferencia > 0)
                                                <span
                                                    class="badge badge-warning">+S/.{{ number_format($turno->diferencia, 2) }}</span>
                                            @else
                                                <span
                                                    class="badge badge-danger">S/.{{ number_format($turno->diferencia, 2) }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($turno->estado === 'abierta')
                                            <span class="badge badge-success">@lang('caja.open')</span>
                                        @else
                                            <span class="badge badge-secondary">@lang('caja.closed')</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            @can('ver historial caja')
                                                <a href="{{ route('caja.show-turno', $turno) }}" class="btn btn-sm btn-info"
                                                    title="@lang('caja.view_detail')">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @endcan
                                            @can('ver historial caja')
                                                @if ($turno->estado === 'cerrada' && !$turno->pagos()->exists())
                                                    <form action="{{ route('caja.destroy-turno', $turno) }}" method="POST"
                                                        class="d-inline" onsubmit="return confirm('@lang('caja.are_you_sure_delete_shift')');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger"
                                                            title="@lang('common.delete')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center py-4">
                                        <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                        <p class="text-muted">@lang('caja.no_shifts_registered')</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    {{ $turnos->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

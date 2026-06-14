@extends('layouts.app')

@section('title')
    @lang('gastos.title')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@section('content')
    @php($currencySymbol = __('common.currency_symbol'))
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="@lang('common.close')">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h4 class="alert-heading">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <strong>@lang('common.error')</strong>
            </h4>
            @foreach ($errors->all() as $error)
                <div>{!! $error !!}</div>
            @endforeach
            <button type="button" class="close" data-dismiss="alert" aria-label="@lang('common.close')">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('gastos.list_title')</h3>
            <div class="card-tools">
                @can('ver caja')
                    <a href="{{ route('gastos.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus mr-1"></i>
                        @lang('gastos.new_expense')
                    </a>
                @endcan
                <a href="{{ route('caja.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>
                    @lang('common.back')
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="p-3">
                @if ($turnoCaja)
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="info-box bg-danger">
                                <span class="info-box-icon"><i class="fas fa-minus-circle"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('gastos.total_expenses')</span>
                                    <span
                                        class="info-box-number">{{ $currencySymbol }}{{ number_format($totalGastos, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="alert alert-info mb-3">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>@lang('gastos.no_open_cash_shift')</strong>
                        <div class="mb-0">@lang('gastos.viewing_expenses_without_shift')</div>
                    </div>
                @endif

                <form method="GET" action="{{ route('gastos.index') }}" class="mb-3" id="filtrosForm">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <input type="text" class="form-control auto-submit" name="search"
                                placeholder="@lang('common.search_by_description_id')" value="{{ request('search') }}">
                        </div>

                        <div class="col-md-3 mb-2">
                            <select class="form-control auto-submit" name="categoria">
                                <option value="">@lang('productos.all_categories')</option>
                                @foreach ($categorias as $key => $label)
                                    <option value="{{ $key }}"
                                        {{ request('categoria') === $key ? 'selected' : '' }}>{{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <a href="{{ route('gastos.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                    </div>

                    <input type="hidden" name="orden" value="{{ request('orden', 'fecha') }}">
                    <input type="hidden" name="direccion" value="{{ request('direccion', 'desc') }}">
                </form>

                <div id="tablaContainer">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>
                                        <a
                                            href="{{ route('gastos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => request('orden') === 'id' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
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
                                            href="{{ route('gastos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'fecha', 'direccion' => request('orden') === 'fecha' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('gastos.date')
                                            @if (request('orden') === 'fecha')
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
                                            href="{{ route('gastos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'descripcion', 'direccion' => request('orden') === 'descripcion' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('gastos.description')
                                            @if (request('orden') === 'descripcion')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('gastos.category')</th>
                                    <th>
                                        <a
                                            href="{{ route('gastos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'monto', 'direccion' => request('orden') === 'monto' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('gastos.amount')
                                            @if (request('orden') === 'monto')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('gastos.cashier')</th>
                                    <th>@lang('gastos.cash_shift_info')</th>
                                    <th>@lang('common.info')</th>
                                    <th>@lang('productos.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($gastos as $gasto)
                                    <tr>
                                        <td>{{ $gasto->id }}</td>
                                        <td>{{ $gasto->fecha->format('d/m/Y') }}</td>
                                        <td>
                                            <strong>{{ $gasto->descripcion }}</strong>
                                        </td>
                                        <td>
                                            @if ($gasto->categoria)
                                                <span class="badge badge-info">{{ ucfirst($gasto->categoria) }}</span>
                                            @else
                                                <span class="text-muted">{{ __('common.not_available') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <strong
                                                class="text-danger">{{ $currencySymbol }}{{ number_format($gasto->monto, 2) }}</strong>
                                        </td>
                                        <td>{{ $gasto->usuario->name ?? __('common.not_available') }}</td>
                                        <td>
                                            @if ($gasto->turnoCaja)
                                                <span class="badge badge-info">#{{ $gasto->turnoCaja->id }}</span>
                                            @else
                                                <span class="badge badge-secondary">@lang('gastos.without_shift')</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($gasto->observaciones)
                                                <small
                                                    class="text-muted">{{ Str::limit($gasto->observaciones, 50) }}</small>
                                            @else
                                                <span class="text-muted">{{ __('common.not_available') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @can('ver caja')
                                                <div class="btn-group">
                                                    <a href="{{ route('gastos.edit', $gasto) }}" class="btn btn-warning btn-sm"
                                                        title="@lang('common.edit')">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('gastos.destroy', $gasto) }}" method="POST"
                                                        class="d-inline"
                                                        onsubmit="return confirm('{{ __('gastos.delete_confirm') }}');">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                </div>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                                <p class="mb-0">@lang('gastos.no_expenses')</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $gastos->links() }}
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

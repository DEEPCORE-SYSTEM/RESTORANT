@extends('layouts.app')

@section('title', __('caja.open_cash_title'))
@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">@lang('caja.cash')</h1>
                </div>
            </div>
        </div>
    </div>
    <div class="card card-primary card-outline card-elevation" id="formAbrirCaja">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-cash-register mr-2"></i>
                @lang('caja.cash_opening')
            </h3>
        </div>
        <div class="card-body">
            <form action="{{ route('caja.abrir') }}" method="POST" id="formApertura">
                @csrf
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label for="monto_apertura" class="form-label">
                            <i class="fas fa-money-bill-wave mr-1"></i>
                            @lang('caja.cash_money')
                        </label>
                        <div class="input-group input-group-lg">
                            <div class="input-group-prepend">
                                <span class="input-group-text">S/</span>
                            </div>
                            <input type="text" name="monto_apertura" id="monto_apertura"
                                class="form-control form-control-custom" placeholder="@lang('caja.enter_initial_amount')" required autofocus>
                        </div>
                        @error('monto_apertura')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @if ($errors->any() && !$errors->has('monto_apertura'))
                            <div class="text-danger small mt-1">{{ $errors->first() }}</div>
                        @endif
                    </div>
                    <div class="col-md-3">
                        <label class="form-label d-block"></label>
                        @can('abrir caja')
                            <button type="submit" class="btn btn-success btn-block">
                                <i class="fas fa-check-circle"></i>
                                @lang('caja.open_cash')
                            </button>
                        @endcan
                    </div>
                </div>
                <div class="card card-secondary collapsed-card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-money-bill-wave mr-2"></i>
                            @lang('common.bill_identifier')
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse" data-toggle="tooltip"
                                title="@lang('caja.collapse')">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>

                    <div class="card-header">
                        <div class="row g-2">
                            @foreach ($billetes ?? [10, 20, 50, 100, 200] as $b)
                                <div class="col-md-2 col-sm-4 col-6">
                                    <label class="dinero-label">S/.{{ $b }}</label>
                                    <input type="number" step="any" min="0" name="billetes[{{ $b }}]"
                                        id="billete_{{ $b }}"
                                        class="form-control form-control-sm billete-input py-1" placeholder="0"
                                        value="0">
                                </div>
                            @endforeach

                            <div class="col-md-2 col-sm-12">
                                <label class="dinero-label">@lang('common.total')</label>
                                <div class="form-control form-control-sm bg-light fw-bold text-end py-1"
                                    id="total_billetes">
                                    S/.0.00
                                </div>
                            </div>
                        </div>

                        <hr class="my-2">
                        <div class="row g-2">
                            @foreach ($monedas ?? [5, 2, 1, 0.5, 0.2, 0.1] as $m)
                                @php $id = str_replace('.', '_', (string)$m); @endphp
                                <div class="col-md-2 col-sm-4 col-6">
                                    <label class="dinero-label">S/.{{ number_format($m, 2) }}</label>
                                    <input type="number" step="any" min="0"
                                        name="billetes[monedas][{{ $m }}]" id="moneda_{{ $id }}"
                                        class="form-control form-control-sm billete-input py-1" placeholder="0"
                                        value="0" step="1">
                                </div>
                            @endforeach
                        </div>

                    </div>

                </div>

                <div class="form-group">
                    <label for="observaciones_apertura" class="form-label">
                        <i class="fas fa-sticky-note mr-1"></i>
                        @lang('gastos.observations') @lang('common.optional_label')
                    </label>
                    <textarea name="observaciones_apertura" id="observaciones_apertura" class="form-control form-control-custom"
                        rows="2" placeholder="@lang('caja.observations_opening')"></textarea>
                </div>
            </form>
        </div>
    </div>
    @if (isset($historialTurnos) && $historialTurnos->count() > 0)
        <div class="card card-primary card-outline card-elevation">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-history mr-2"></i>
                    @lang('caja.cash_shift_history')
                </h3>
            </div>
            <div class="card-body p-2">
                @foreach ($historialTurnos as $index => $turno)
                    <div class="card card-secondary collapsed-card mb-2">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-calendar-alt mr-2"></i>
                                @lang('caja.shift_number'){{ $turno->id }} - {{ $turno->fecha_apertura->format('d/m/Y H:i') }}
                                @if ($turno->estado === 'cerrada')
                                    <span class="badge badge-secondary ml-2">@lang('caja.closed')</span>
                                @else
                                    <span class="badge badge-success ml-2">@lang('common.opened')</span>
                                @endif
                            </h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse"
                                    data-toggle="tooltip" title="@lang('caja.collapse')">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <strong><i class="fas fa-user mr-2"></i>@lang('caja.cashier'):</strong>
                                    <p class="text-muted mb-0">{{ $turno->cajero->name ?? __('common.not_available') }}
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong><i
                                            class="fas fa-dollar-sign mr-2 text-success"></i>@lang('caja.opening_amount'):</strong>
                                    <p class="text-muted mb-0">S/.{{ number_format($turno->monto_apertura, 2) }}</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong><i class="fas fa-cash-register mr-2 text-info"></i>@lang('caja.total_sales'):</strong>
                                    <p class="text-muted mb-0">S/.{{ number_format($turno->total_ventas ?? 0, 2) }}
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong><i class="fas fa-receipt mr-2 text-info"></i>@lang('caja.total_orders'):</strong>
                                    <p class="text-muted mb-0">
                                        {{ $turno->total_pedidos ?? 0 }}
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong><i class="fas fa-calculator mr-2 text-success"></i>@lang('caja.expected_amount'):</strong>
                                    <p class="text-muted mb-0">
                                        S/.{{ number_format($turno->monto_esperado ?? $turno->monto_apertura, 2) }}
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong><i
                                            class="fas fa-money-bill-wave mr-2 text-warning"></i>@lang('caja.closing_amount'):</strong>
                                    <p class="text-muted mb-0">
                                        {{ $turno->monto_cierre ? 'S/.' . number_format($turno->monto_cierre, 2) : __('caja.pending') }}
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong><i class="fas fa-clock mr-2 text-secondary"></i>@lang('caja.opening_date'):</strong>
                                    <p class="text-muted mb-0">{{ $turno->fecha_apertura->format('d/m/Y H:i:s') }}</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong><i class="fas fa-clock mr-2 text-secondary"></i>@lang('caja.closing_date'):</strong>
                                    <p class="text-muted mb-0">
                                        {{ $turno->fecha_cierre ? $turno->fecha_cierre->format('d/m/Y H:i:s') : __('caja.pending') }}
                                    </p>
                                </div>
                                @if ($turno->diferencia !== null)
                                    <div class="col-md-6 mb-3">
                                        <strong><i
                                                class="fas fa-balance-scale mr-2 {{ $turno->diferencia == 0 ? 'text-success' : 'text-danger' }}"></i>@lang('caja.difference'):</strong>
                                        <p class="mb-0">
                                            <span class="{{ $turno->diferencia == 0 ? 'text-success' : 'text-danger' }}">
                                                S/.{{ number_format($turno->diferencia, 2) }}
                                            </span>
                                        </p>
                                    </div>
                                @endif
                                @if ($turno->observaciones_apertura)
                                    <div class="col-12 mb-3">
                                        <strong>@lang('caja.opening_notes'):</strong>
                                        <p class="text-muted mb-0">{{ $turno->observaciones_apertura }}</p>
                                    </div>
                                @endif
                                @if ($turno->observaciones_cierre)
                                    <div class="col-12 mb-3">
                                        <strong>@lang('caja.closing_notes'):</strong>
                                        <p class="text-muted mb-0">{{ $turno->observaciones_cierre }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const montoInput = document.getElementById('monto_apertura');
            if (montoInput) {
                montoInput.addEventListener('input', function(e) {

                    let value = e.target.value.replace(/[^\d.]/g, '');
                    const parts = value.split('.');
                    if (parts.length > 2) {
                        value = parts[0] + '.' + parts.slice(1).join('');
                    }
                    if (parts.length === 2 && parts[1].length > 2) {
                        value = parts[0] + '.' + parts[1].substring(0, 2);
                    }
                    e.target.value = value;
                });
                montoInput.focus();
            }

            function calcularTotalBilletes() {
                const billetes = {
                    10: parseFloat(document.getElementById('billete_10').value) || 0,
                    20: parseFloat(document.getElementById('billete_20').value) || 0,
                    50: parseFloat(document.getElementById('billete_50').value) || 0,
                    100: parseFloat(document.getElementById('billete_100').value) || 0,
                    200: parseFloat(document.getElementById('billete_200').value) || 0,
                };

                const monedas = {
                    5: parseFloat(document.getElementById('moneda_5').value) || 0,
                    2: parseFloat(document.getElementById('moneda_2').value) || 0,
                    1: parseFloat(document.getElementById('moneda_1').value) || 0,
                    0.5: parseFloat(document.getElementById('moneda_0_5').value) || 0,
                    0.2: parseFloat(document.getElementById('moneda_0_2').value) || 0,
                    0.1: parseFloat(document.getElementById('moneda_0_1').value) || 0,
                };

                const total = (billetes[10] * 10) + (billetes[20] * 20) + (billetes[50] * 50) +
                    (billetes[100] * 100) + (billetes[200] * 200) +
                    (monedas[5] * 5) + (monedas[2] * 2) + (monedas[1] * 1) +
                    (monedas[0.5] * 0.5) + (monedas[0.2] * 0.2) + (monedas[0.1] * 0.1);

                const totalBilletesElement = document.getElementById('total_billetes');
                if (totalBilletesElement) {
                    totalBilletesElement.textContent = 'S/.' + total.toFixed(2);
                }
            }


            const billeteInputs = document.querySelectorAll('.billete-input');
            billeteInputs.forEach(input => {
                input.addEventListener('input', calcularTotalBilletes);
            });


            calcularTotalBilletes();
        });
    </script>
@endpush

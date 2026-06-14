@extends('layouts.app')

@section('title')
    @lang('compras.view_purchase') #{{ $compra->id }}
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-info-circle mr-2"></i>@lang('compras.purchase_info')</h3>
                    <div class="card-tools">
                        @if ($compra->estado !== 'pagada')
                            <a href="{{ route('compras.edit', $compra) }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit mr-1"></i>@lang('common.edit')
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>@lang('compras.supplier'):</strong>
                                {{ $compra->proveedor->nombre_completo ?? __('compras.no_supplier') }}</p>
                            <p><strong>@lang('compras.document_type'):</strong> <span
                                    class="badge badge-info">{{ ucfirst($compra->tipo_documento) }}</span></p>
                            <p><strong>@lang('compras.document_number'):</strong> {{ $compra->numero_documento ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>@lang('compras.purchase_date'):</strong> {{ $compra->fecha_compra->format('d/m/Y') }}</p>
                            <p><strong>@lang('compras.due_date'):</strong>
                                {{ $compra->fecha_vencimiento ? $compra->fecha_vencimiento->format('d/m/Y') : '-' }}</p>
                            <p><strong>@lang('common.status'):</strong>
                                @if ($compra->estado === 'pagada')
                                    <span
                                        class="badge badge-success">{{ ucfirst(str_replace('_', ' ', $compra->estado)) }}</span>
                                @elseif ($compra->estado === 'parcialmente_pagada')
                                    <span
                                        class="badge badge-warning">{{ ucfirst(str_replace('_', ' ', $compra->estado)) }}</span>
                                @else
                                    <span
                                        class="badge badge-danger">{{ ucfirst(str_replace('_', ' ', $compra->estado)) }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    @if ($compra->observaciones)
                        <hr>
                        <p><strong>@lang('compras.observations'):</strong> {{ $compra->observaciones }}</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-box mr-2"></i>@lang('compras.products')</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>@lang('compras.product')</th>
                                <th>@lang('common.quantity')</th>
                                <th>@lang('compras.unit_price')</th>
                                <th>@lang('common.discount')</th>
                                <th>@lang('common.subtotal')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($compra->detalles as $detalle)
                                <tr>
                                    <td>{{ $detalle->producto->nombre }}</td>
                                    <td>{{ $detalle->cantidad }}</td>
                                    <td>S/.{{ number_format($detalle->precio_unitario, 2) }}</td>
                                    <td>S/.{{ number_format($detalle->descuento, 2) }}</td>
                                    <td><strong>S/.{{ number_format($detalle->subtotal, 2) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-right">@lang('common.subtotal'):</th>
                                <th>S/.{{ number_format($compra->subtotal, 2) }}</th>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-right">@lang('reportes.tax'):</th>
                                <th>S/.{{ number_format($compra->impuesto, 2) }}</th>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-right">@lang('common.total'):</th>
                                <th>S/.{{ number_format($compra->total, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-money-bill-wave mr-2"></i>@lang('compras.payments_made')</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>@lang('common.date')</th>
                                <th>@lang('compras.amount')</th>
                                <th>@lang('compras.payment_method')</th>
                                <th>@lang('menu.users')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($compra->pagos as $pago)
                                <tr>
                                    <td>{{ $pago->fecha_pago->format('d/m/Y') }}</td>
                                    <td><strong>S/.{{ number_format($pago->monto, 2) }}</strong></td>
                                    <td><span
                                            class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $pago->metodo_pago)) }}</span>
                                    </td>
                                    <td>{{ $pago->usuario->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">@lang('compras.no_payments')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-calculator mr-2"></i>@lang('compras.financial_summary')</h3>
                </div>
                <div class="card-body">
                    <div class="info-box mb-3">
                        <span class="info-box-icon bg-info"><i class="fas fa-dollar-sign"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">@lang('compras.total_purchase')</span>
                            <span class="info-box-number">S/.{{ number_format($compra->total, 2) }}</span>
                        </div>
                    </div>
                    <div class="info-box mb-3">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">@lang('compras.paid')</span>
                            <span class="info-box-number">S/.{{ number_format($compra->monto_pagado, 2) }}</span>
                        </div>
                    </div>
                    <div class="info-box mb-3">
                        <span class="info-box-icon bg-danger"><i class="fas fa-exclamation-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">@lang('compras.owed')</span>
                            <span class="info-box-number">S/.{{ number_format($compra->monto_adeudado, 2) }}</span>
                        </div>
                    </div>

                    @if ($compra->monto_adeudado > 0)
                        <hr>
                        <button type="button" class="btn btn-success btn-block" data-toggle="modal"
                            data-target="#modalPago">
                            <i class="fas fa-money-bill-wave mr-2"></i>@lang('compras.add_payment')
                        </button>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-user mr-2"></i>@lang('compras.additional_info')</h3>
                </div>
                <div class="card-body">
                    <p><strong>@lang('menu.users'):</strong> {{ $compra->usuario->name ?? '-' }}</p>
                    <p><strong>@lang('compras.created_at')</strong>: {{ $compra->created_at->format('d/m/Y H:i') }}</p>
                    <p><strong>@lang('compras.updated_at')</strong>: {{ $compra->updated_at->format('d/m/Y H:i') }}</p>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="modalPago" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('compras.agregar-pago', $compra) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h4 class="modal-title">@lang('compras.add_payment')</h4>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>@lang('compras.amount') <span class="text-danger">*</span></label>
                            <input type="number" name="monto" class="form-control" step="any" min="0"
                                required>
                            <small class="text-muted">@lang('compras.owed'):
                                S/.{{ number_format($compra->monto_adeudado, 2) }}</small>
                        </div>
                        <div class="form-group">
                            <label>@lang('compras.payment_date') <span class="text-danger">*</span></label>
                            <input type="date" name="fecha_pago" class="form-control" value="{{ date('Y-m-d') }}"
                                required>
                        </div>
                        <div class="form-group">
                            <label>@lang('compras.payment_method') <span class="text-danger">*</span></label>
                            <select name="metodo_pago" class="form-control" required>
                                <option value="efectivo">@lang('caja.cash')</option>
                                <option value="transferencia">@lang('mesas.transfer')</option>
                                <option value="cheque">@lang('common.check')</option>
                                <option value="otro">@lang('common.other')</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>@lang('compras.observations')</label>
                            <textarea name="observaciones" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">@lang('caja.cancel')</button>
                        <button type="submit" class="btn btn-success">@lang('compras.add_payment')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

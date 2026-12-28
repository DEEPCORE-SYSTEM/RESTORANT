@extends('layouts.app')

@section('title', __('caja.bar_pending_orders'))

@push('styles')
    <style>
        .comanda-card {
            transition: all 0.2s;
        }

        .comanda-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .producto-item {
            transition: all 0.2s;
        }
    </style>
@endpush

@section('content')

    <div class="row mb-3">
        <div class="col-12">
            <div class="card card-primary card-outline card-tabs">
                <div class="card-header p-0 pt-1">
                    <ul class="nav nav-tabs" id="barra-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="pendientes-tab" data-toggle="tab" href="#pendientes" role="tab"
                                aria-controls="pendientes" aria-selected="true">
                                <i class="fas fa-list mr-2"></i>
                                @lang('caja.pending_orders')
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="historial-tab" data-toggle="tab" href="#historial" role="tab"
                                aria-controls="historial" aria-selected="false">
                                <i class="fas fa-history mr-2"></i>
                                @lang('caja.history')
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="barra-tabs-content">

                        <div class="tab-pane fade show active" id="pendientes" role="tabpanel"
                            aria-labelledby="pendientes-tab">
                            <div class="row">
                                @forelse($comandas as $comanda)
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="card comanda-card">
                                            <div
                                                class="card-header bg-{{ $comanda->estado === 'pendiente' ? 'warning' : ($comanda->estado === 'en_preparacion' ? 'info' : 'success') }}">
                                                <h3 class="card-title">
                                                    <i class="fas fa-glass-martini-alt mr-2"></i>
                                                    @lang('caja.bar_command') #{{ $comanda->numero_comanda }}
                                                </h3>
                                                <div class="card-tools">
                                                    <span class="badge badge-light badge-lg">
                                                        @lang('caja.status_' . $comanda->estado)
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                @if ($comanda->pedido->mesa)
                                                    <div class="info-box mb-3">
                                                        <span class="info-box-icon bg-info elevation-1">
                                                            <i class="fas fa-table"></i>
                                                        </span>
                                                        <div class="info-box-content">
                                                            <span class="info-box-text">@lang('caja.table_label_header')</span>
                                                            <span
                                                                class="info-box-number">{{ $comanda->pedido->mesa->numero }}</span>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="info-box mb-3">
                                                        <span class="info-box-icon bg-success elevation-1">
                                                            <i class="fas fa-shopping-bag"></i>
                                                        </span>
                                                        <div class="info-box-content">
                                                            <span class="info-box-text">@lang('common.type')</span>
                                                            <span class="info-box-number">@lang('common.takeout')</span>
                                                        </div>
                                                    </div>
                                                @endif

                                                <div class="info-box mb-3">
                                                    <span class="info-box-icon bg-warning elevation-1">
                                                        <i class="fas fa-user"></i>
                                                    </span>
                                                    <div class="info-box-content">
                                                        <span class="info-box-text">@lang('caja.waiter_label')</span>
                                                        <span
                                                            class="info-box-number">{{ $comanda->pedido->mesero->name }}</span>
                                                    </div>
                                                </div>

                                                <div class="info-box mb-3">
                                                    <span class="info-box-icon bg-secondary elevation-1">
                                                        <i class="fas fa-clock"></i>
                                                    </span>
                                                    <div class="info-box-content">
                                                        <span class="info-box-text">@lang('caja.sent_label')</span>
                                                        <span
                                                            class="info-box-number">{{ $comanda->enviada_at->format('H:i') }}</span>
                                                    </div>
                                                </div>

                                                <hr>

                                                <h5 class="mb-3">
                                                    <i class="fas fa-list mr-2"></i>@lang('common.products')
                                                </h5>

                                                <div class="list-group list-group-flush">
                                                    @foreach ($comanda->detalles as $detalle)
                                                        <div
                                                            class="list-group-item producto-item p-2 mb-2 rounded border-{{ $detalle->estado === 'listo' ? 'success' : ($detalle->estado === 'preparando' ? 'warning' : 'secondary') }}">
                                                            <div
                                                                class="d-flex justify-content-between align-items-start mb-2">
                                                                <div class="grow">
                                                                    <h6 class="mb-1 font-weight-bold">
                                                                        {{ $detalle->detallePedido->producto->nombre }}
                                                                    </h6>
                                                                    <small class="text-muted">
                                                                        <i class="fas fa-hashtag mr-1"></i>
                                                                        @lang('common.quantity'): <strong>{{ $detalle->cantidad }}</strong>
                                                                    </small>
                                                                    @if ($detalle->detallePedido->observaciones)
                                                                        <br><small class="text-info">
                                                                            <i class="fas fa-info-circle mr-1"></i>
                                                                            {{ $detalle->detallePedido->observaciones }}
                                                                        </small>
                                                                    @endif
                                                                </div>
                                                                <span
                                                                    class="badge badge-{{ $detalle->estado === 'listo' ? 'success' : ($detalle->estado === 'preparando' ? 'warning' : 'secondary') }} badge-lg">
                                                                    @lang('caja.status_' . $detalle->estado)
                                                                </span>
                                                            </div>

                                                            <div class="d-flex gap-2">
                                                                @if ($detalle->estado === 'pendiente')
                                                                    <form
                                                                        action="{{ route('barra.marcar-preparando', $detalle) }}"
                                                                        method="POST" class="d-inline">
                                                                        @csrf
                                                                        <button type="submit"
                                                                            class="btn btn-warning btn-sm">
                                                                            <i class="fas fa-hourglass-half mr-1"></i>
                                                                            @lang('caja.preparing')
                                                                        </button>
                                                                    </form>
                                                                    <form
                                                                        action="{{ route('barra.marcar-listo', $detalle) }}"
                                                                        method="POST" class="d-inline">
                                                                        @csrf
                                                                        <button type="submit"
                                                                            class="btn btn-success btn-sm">
                                                                            <i class="fas fa-check mr-1"></i>
                                                                            @lang('mesas.ready')
                                                                        </button>
                                                                    </form>
                                                                @elseif($detalle->estado === 'preparando')
                                                                    <form
                                                                        action="{{ route('barra.marcar-listo', $detalle) }}"
                                                                        method="POST" class="d-inline">
                                                                        @csrf
                                                                        <button type="submit"
                                                                            class="btn btn-success btn-sm btn-block">
                                                                            <i class="fas fa-check mr-1"></i>
                                                                            @lang('caja.mark_as_ready')
                                                                        </button>
                                                                    </form>
                                                                @else
                                                                    <span class="badge badge-success badge-lg">
                                                                        <i class="fas fa-check-circle mr-1"></i>
                                                                        @lang('caja.completed')
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                            @if ($comanda->estado === 'completa')
                                                <div class="card-footer bg-success">
                                                    <small class="text-white">
                                                        <i class="fas fa-check-circle mr-2"></i>
                                                        @lang('caja.command_completed') {{ $comanda->completada_at->format('H:i') }}
                                                    </small>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12">
                                        <div class="alert alert-info">
                                            <h5><i class="icon fas fa-info"></i> @lang('caja.no_pending_orders')</h5>
                                            <p class="mb-0">@lang('caja.no_orders_waiting_bar')</p>
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                        </div>


                        <div class="tab-pane fade" id="historial" role="tabpanel" aria-labelledby="historial-tab">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-bordered">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="col-cmd-num">@lang('caja.command_number')</th>
                                            <th>@lang('caja.table_label_header')</th>
                                            <th>@lang('caja.waiter_label')</th>
                                            <th class="col-cmd-prods">@lang('common.products')</th>
                                            <th class="col-cmd-sent">@lang('pedidos.sent')</th>
                                            <th class="col-cmd-sent">@lang('caja.completed')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($historial as $comanda)
                                            <tr>
                                                <td>
                                                    <strong>#{{ $comanda->numero_comanda }}</strong>
                                                </td>
                                                <td>
                                                    @if ($comanda->pedido->mesa)
                                                        <i class="fas fa-table mr-1"></i>
                                                        @lang('common.table') {{ $comanda->pedido->mesa->numero }}
                                                    @else
                                                        <i class="fas fa-shopping-bag mr-1 text-info"></i>
                                                        <span class="text-muted">@lang('common.takeout')</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <i class="fas fa-user mr-1"></i>
                                                    {{ $comanda->pedido->mesero->name }}
                                                </td>
                                                <td>
                                                    <small>
                                                        @foreach ($comanda->detalles->take(3) as $detalle)
                                                            <div>
                                                                <strong>{{ $detalle->cantidad }}x</strong>
                                                                {{ $detalle->detallePedido->producto->nombre }}
                                                            </div>
                                                        @endforeach
                                                        @if ($comanda->detalles_count > 3)
                                                            <div class="text-muted">
                                                                +{{ $comanda->detalles_count - 3 }} @lang('caja.more_items')
                                                            </div>
                                                        @endif
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <i class="fas fa-clock mr-1"></i>
                                                        {{ $comanda->enviada_at->format('d/m/Y H:i') }}
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <i class="fas fa-check-circle mr-1 text-success"></i>
                                                        {{ $comanda->completada_at->format('d/m/Y H:i') }}
                                                    </small>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <div class="text-muted">
                                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                                        <p class="mb-0">@lang('caja.no_completed_commands_history')</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            let syncInFlight = false;
            let pendingSync = false;

            async function refrescarTableroBarra(reproducirSonido = false) {
                if (syncInFlight) {
                    pendingSync = true;
                    return;
                }
                syncInFlight = true;
                try {
                    const res = await fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store'
                    });
                    if (!res.ok) return;
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const nuevoPendientes = doc.getElementById('pendientes');
                    const actualPendientes = document.getElementById('pendientes');
                    if (nuevoPendientes && actualPendientes) {
                        actualPendientes.innerHTML = nuevoPendientes.innerHTML;
                    }

                    const nuevoHistorial = doc.getElementById('historial');
                    const actualHistorial = document.getElementById('historial');
                    if (nuevoHistorial && actualHistorial) {
                        actualHistorial.innerHTML = nuevoHistorial.innerHTML;
                    }

                    if (reproducirSonido && window.AppRealtime?.playNotificationSound) {
                        window.AppRealtime.playNotificationSound('alta');
                    }
                } catch (err) {
                    console.warn('Error actualizando tablero de barra:', err);
                } finally {
                    syncInFlight = false;
                    if (pendingSync) {
                        pendingSync = false;
                        refrescarTableroBarra(false);
                    }
                }
            }

            window.addEventListener('app:realtime', (customEvent) => {
                const evento = customEvent.detail?.evento;
                if (!evento) return;

                const payload = evento.payload || {};
                if (evento.tipo === 'comanda_generada') {
                    const tipos = (payload.comandas || []).map(c => c.tipo);
                    if (tipos.length === 0 || tipos.includes('barra')) {
                        refrescarTableroBarra(true);
                    }
                    return;
                }

                if (['detalle_comanda_preparando', 'detalle_comanda_listo', 'comanda_completa'].includes(evento.tipo)) {
                    if (!payload.tipo_comanda || payload.tipo_comanda === 'barra') {
                        refrescarTableroBarra(false);
                    }
                    return;
                }

                if (evento.tipo === 'pedido_cancelado') {
                    refrescarTableroBarra(false);
                }
            });

            document.addEventListener('DOMContentLoaded', function() {
                setInterval(() => {
                    if (!document.hidden) {
                        refrescarTableroBarra(false);
                    }
                }, 30000);
            });
        })();
    </script>
@endpush

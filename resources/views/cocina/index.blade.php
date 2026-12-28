@extends('layouts.app')

@section('title', __('caja.kitchen_pending_orders'))

@push('styles')
    <style>
        /* Kitchen display: designed for distance reading */
        .cocina-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--c-border);
        }

        .cocina-header h1 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--c-ink);
            margin: 0;
        }

        .cocina-tabs-wrapper .nav-tabs {
            gap: .25rem;
        }

        .cocina-tabs-wrapper .nav-tabs .nav-link {
            font-size: 1rem !important;
            font-weight: 700 !important;
            padding: .75rem 1.5rem !important;
        }

        /* Comanda grid */
        .comandas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.25rem;
        }

        /* Comanda card */
        .comanda-card {
            border: none !important;
            border-radius: var(--r-lg) !important;
            box-shadow: var(--shadow-md) !important;
            overflow: hidden !important;
            transition: box-shadow var(--dur-base) var(--ease-out) !important;
        }

        .comanda-card:hover {
            box-shadow: var(--shadow-lg) !important;
        }

        /* Header colors per state */
        .comanda-header-pendiente   { background-color: var(--c-warning) !important; }
        .comanda-header-preparacion { background-color: var(--c-info)    !important; }
        .comanda-header-completa    { background-color: var(--c-success)  !important; }

        .comanda-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.25rem;
        }

        .comanda-numero {
            font-size: 1.35rem;
            font-weight: 900;
            color: white;
            letter-spacing: -0.02em;
        }

        .comanda-hora {
            font-size: .85rem;
            color: rgba(255,255,255,.85);
            font-weight: 600;
        }

        /* Comanda meta (mesa, mesero) */
        .comanda-meta {
            display: flex;
            gap: 1.5rem;
            padding: .85rem 1.25rem;
            background-color: var(--c-surface);
            border-bottom: 1px solid var(--c-border);
        }

        .comanda-meta-item {
            display: flex;
            flex-direction: column;
            gap: .1rem;
        }

        .comanda-meta-label {
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--c-muted);
        }

        .comanda-meta-value {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--c-ink);
        }

        /* Products */
        .comanda-productos {
            padding: 1rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: .75rem;
        }

        .producto-row {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: .75rem 1rem;
            border-radius: var(--r-md);
            background-color: var(--c-surface);
            transition: background-color var(--dur-fast);
        }

        .producto-row.estado-preparando { background-color: oklch(0.95 0.04 68); }
        .producto-row.estado-listo      { background-color: var(--c-success-light); }

        /* Quantity badge — huge for distance reading */
        .qty-badge {
            min-width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--r-md);
            font-size: 1.6rem;
            font-weight: 900;
            flex-shrink: 0;
            line-height: 1;
        }

        .qty-badge.pendiente   { background-color: var(--c-primary-light); color: var(--c-primary); }
        .qty-badge.preparando  { background-color: oklch(0.95 0.08 68);    color: var(--c-warning-dark); }
        .qty-badge.listo       { background-color: var(--c-success-light);  color: var(--c-success-dark); }

        .producto-info {
            flex: 1;
            min-width: 0;
        }

        .producto-nombre {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--c-ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .producto-nota {
            font-size: .82rem;
            color: var(--c-info);
            margin-top: .15rem;
        }

        .producto-actions {
            display: flex;
            flex-direction: column;
            gap: .4rem;
            flex-shrink: 0;
        }

        .producto-actions .btn {
            min-height: 40px !important;
            font-size: .82rem !important;
            white-space: nowrap;
        }

        /* Comanda footer when complete */
        .comanda-footer-completa {
            background-color: var(--c-success);
            padding: .65rem 1.25rem;
            color: white;
            font-size: .85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        /* Empty state */
        .cocina-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem 1rem;
            color: var(--c-muted);
        }

        .cocina-empty i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
            color: var(--c-border-strong);
        }

        .cocina-empty p { font-size: 1.1rem; font-weight: 600; margin: 0; }
    </style>
@endpush

@section('content')
    <div class="cocina-header">
        <h1><i class="fas fa-fire-alt mr-2 text-primary"></i>@lang('caja.kitchen_pending_orders')</h1>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted cocina-clock" id="cocinaHora"></span>
            <a href="#" onclick="location.reload();return false" class="btn btn-secondary btn-sm">
                <i class="fas fa-sync-alt"></i>
            </a>
        </div>
    </div>

    <div class="cocina-tabs-wrapper">
        <div class="card shadow-sm r-lg">
            <div class="card-header p-0">
                <ul class="nav nav-tabs px-3 pt-2" id="cocina-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="pendientes-tab" data-toggle="tab" href="#pendientes"
                            role="tab" aria-selected="true">
                            <i class="fas fa-fire mr-2"></i>@lang('caja.pending_orders')
                            @if ($comandas->count() > 0)
                                <span class="badge badge-danger ml-1">{{ $comandas->count() }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="historial-tab" data-toggle="tab" href="#historial"
                            role="tab" aria-selected="false">
                            <i class="fas fa-history mr-2"></i>@lang('caja.history')
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="cocina-tabs-content">

                    {{-- Pendientes tab --}}
                    <div class="tab-pane fade show active" id="pendientes" role="tabpanel">
                        <div class="comandas-grid">
                            @forelse($comandas as $comanda)
                                @php
                                    $headerClass = $comanda->estado === 'pendiente'
                                        ? 'comanda-header-pendiente'
                                        : ($comanda->estado === 'en_preparacion' ? 'comanda-header-preparacion' : 'comanda-header-completa');
                                @endphp
                                <div class="comanda-card card">
                                    <div class="comanda-header {{ $headerClass }}">
                                        <span class="comanda-numero">
                                            <i class="fas fa-receipt mr-1 icon-receipt-sm"></i>
                                            #{{ $comanda->numero_comanda }}
                                        </span>
                                        <span class="comanda-hora">{{ $comanda->enviada_at->format('H:i') }}</span>
                                    </div>

                                    <div class="comanda-meta">
                                        <div class="comanda-meta-item">
                                            <span class="comanda-meta-label">
                                                @if ($comanda->pedido->mesa)
                                                    <i class="fas fa-table mr-1"></i>@lang('caja.table_label_header')
                                                @else
                                                    <i class="fas fa-shopping-bag mr-1"></i>@lang('caja.type_label')
                                                @endif
                                            </span>
                                            <span class="comanda-meta-value">
                                                @if ($comanda->pedido->mesa)
                                                    {{ $comanda->pedido->mesa->numero }}
                                                @else
                                                    @lang('common.takeout')
                                                @endif
                                            </span>
                                        </div>
                                        <div class="comanda-meta-item">
                                            <span class="comanda-meta-label">
                                                <i class="fas fa-user mr-1"></i>@lang('caja.waiter_label')
                                            </span>
                                            <span class="comanda-meta-value comanda-meta-lg">
                                                {{ $comanda->pedido->mesero->name }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="comanda-productos">
                                        @foreach ($comanda->detalles as $detalle)
                                            <div class="producto-row estado-{{ $detalle->estado }}">
                                                <div class="qty-badge {{ $detalle->estado }}">{{ $detalle->cantidad }}</div>
                                                <div class="producto-info">
                                                    <div class="producto-nombre">{{ $detalle->detallePedido->producto->nombre }}</div>
                                                    @if ($detalle->detallePedido->observaciones)
                                                        <div class="producto-nota">
                                                            <i class="fas fa-comment-alt mr-1"></i>
                                                            {{ $detalle->detallePedido->observaciones }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="producto-actions">
                                                    @if ($detalle->estado === 'pendiente')
                                                        <form action="{{ route('cocina.marcar-preparando', $detalle) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="btn btn-warning btn-sm">
                                                                <i class="fas fa-fire mr-1"></i>@lang('caja.preparing')
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('cocina.marcar-listo', $detalle) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="btn btn-success btn-sm">
                                                                <i class="fas fa-check mr-1"></i>@lang('mesas.ready')
                                                            </button>
                                                        </form>
                                                    @elseif($detalle->estado === 'preparando')
                                                        <form action="{{ route('cocina.marcar-listo', $detalle) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="btn btn-success btn-sm">
                                                                <i class="fas fa-check mr-1"></i>@lang('caja.mark_as_ready')
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="badge badge-success badge-lg">
                                                            <i class="fas fa-check-circle mr-1"></i>@lang('caja.completed')
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($comanda->estado === 'completa')
                                        <div class="comanda-footer-completa">
                                            <i class="fas fa-check-circle"></i>
                                            @lang('caja.command_completed') {{ $comanda->completada_at->format('H:i') }}
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="cocina-empty">
                                    <i class="fas fa-check-circle text-success"></i>
                                    <p>@lang('caja.no_pending_orders')</p>
                                    <small class="text-muted">@lang('caja.no_orders_waiting_kitchen')</small>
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

            async function refrescarTableroCocina(reproducirSonido = false) {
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

                    const nuevoTab = doc.getElementById('pendientes-tab');
                    const actualTab = document.getElementById('pendientes-tab');
                    if (nuevoTab && actualTab) {
                        actualTab.innerHTML = nuevoTab.innerHTML;
                    }

                    if (reproducirSonido && window.AppRealtime?.playNotificationSound) {
                        window.AppRealtime.playNotificationSound('alta');
                    }
                } catch (err) {
                    console.warn('Error actualizando tablero de cocina:', err);
                } finally {
                    syncInFlight = false;
                    if (pendingSync) {
                        pendingSync = false;
                        refrescarTableroCocina(false);
                    }
                }
            }

            window.addEventListener('app:realtime', (customEvent) => {
                const evento = customEvent.detail?.evento;
                if (!evento) return;

                const payload = evento.payload || {};
                if (evento.tipo === 'comanda_generada') {
                    const tipos = (payload.comandas || []).map(c => c.tipo);
                    if (tipos.length === 0 || tipos.includes('cocina')) {
                        refrescarTableroCocina(true);
                    }
                    return;
                }

                if (['detalle_comanda_preparando', 'detalle_comanda_listo', 'comanda_completa'].includes(evento.tipo)) {
                    if (!payload.tipo_comanda || payload.tipo_comanda === 'cocina') {
                        refrescarTableroCocina(false);
                    }
                    return;
                }

                if (evento.tipo === 'pedido_cancelado') {
                    refrescarTableroCocina(false);
                }
            });

            document.addEventListener('DOMContentLoaded', function() {
                const horaEl = document.getElementById('cocinaHora');
                function updateClock() {
                    if (horaEl) {
                        horaEl.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                    }
                }
                updateClock();
                setInterval(updateClock, 1000);

                // Respaldo suave cada 30s sin recargar la página completa
                setInterval(() => {
                    if (!document.hidden) {
                        refrescarTableroCocina(false);
                    }
                }, 30000);
            });
        })();
    </script>
@endpush

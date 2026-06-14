@extends('layouts.app')
@section('title')
    @lang('mesas.title')
@endsection
@section('content')
    {{-- Page header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">@lang('mesas.title')</h1>
            @if ($hayCajaAbierta)
                <p class="page-subtitle">
                    <span class="badge badge-success mr-2"><i class="fas fa-circle" style="font-size:.6em"></i> @lang('mesas.cash_open')</span>
                    @lang('mesas.tap_to_open_order')
                </p>
            @else
                <p class="page-subtitle text-danger">
                    <i class="fas fa-exclamation-triangle mr-1"></i>@lang('mesas.cash_closed')
                </p>
            @endif
        </div>
        @can('crear mesas')
            <a href="{{ route('mesas.create') }}" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i>@lang('mesas.new_table')
            </a>
        @endcan
    </div>

    @if (!$hayCajaAbierta)
        <div class="alert alert-danger mb-4">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <strong>@lang('mesas.cash_closed')</strong>
        </div>
    @endif

    <div class="mesas-grid">
        @forelse ($mesas as $mesa)
            <div class="mesa-card card h-100 estado-{{ $mesa->estado }}
                {{ !$hayCajaAbierta ? 'sin-caja' : '' }}
                {{ $hayCajaAbierta ? 'mesa-clickeable' : '' }}"
                data-mesa-id="{{ $mesa->id }}"
                data-mesa-numero="{{ $mesa->numero }}"
                data-pedido-id="{{ $mesa->pedidoActivo->id ?? '' }}">

                {{-- Card header: table number --}}
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="mesa-numero">{{ $mesa->numero }}</span>
                    <span class="badge badge-{{ $mesa->badge_class }} badge-lg mesa-estado-badge">
                        {{ $mesa->estado_formateado }}
                    </span>
                </div>

                <div class="card-body">
                    <div class="mesa-meta">
                        <span class="mesa-meta-item">
                            <i class="fas fa-map-marker-alt"></i> {{ $mesa->ubicacion }}
                        </span>
                        <span class="mesa-meta-item">
                            <i class="fas fa-users"></i> {{ $mesa->capacidad }}
                        </span>
                    </div>

                    @if (
                        $mesa->pedidoActivo &&
                        ($mesa->pedidoActivo->tiene_detalles ?? $mesa->pedidoActivo->detalles->count() > 0) &&
                        $mesa->pedidoActivo->total > 0)
                        <div class="pedido-info mt-3">
                            <span class="pedido-id">#{{ $mesa->pedidoActivo->id }}</span>
                            <span class="pedido-total">
                                S/. {{ number_format($mesa->pedidoActivo->total, 2) }}
                            </span>
                        </div>
                    @endif
                </div>

                <div class="card-footer">
                    <div class="d-flex gap-2">
                        @can('editar mesas')
                            <a href="{{ route('mesas.edit', $mesa) }}" class="btn btn-secondary btn-sm btn-action"
                                title="@lang('common.edit')" data-action="stop-propagation">
                                <i class="fas fa-edit"></i>
                            </a>
                        @endcan

                        @can('eliminar mesas')
                            <form action="{{ route('mesas.destroy', $mesa) }}" method="POST"
                                class="d-inline form-eliminar" data-mesa-id="{{ $mesa->id }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm btn-action"
                                    title="@lang('common.delete')" data-action="stop-propagation">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endcan
                    </div>

                    @if ($mesa->puedeLiberarse() && $hayCajaAbierta)
                        <form action="{{ route('mesas.liberar', $mesa) }}" method="POST"
                            class="mt-2 form-liberar" data-mesa-id="{{ $mesa->id }}">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm w-100 btn-action"
                                data-action="stop-propagation">
                                <i class="fas fa-times mr-1"></i>@lang('mesas.close_table')
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div style="grid-column:1/-1">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>@lang('mesas.no_tables')
                </div>
            </div>
        @endforelse
    </div>
@endsection

@push('styles')
    <style>
        /* Responsive grid: auto-fit so it works on any tablet width */
        .mesas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1rem;
        }

        @media (min-width: 768px) {
            .mesas-grid { grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); }
        }

        /* Mesa number — large, bold, reads across the room */
        .mesa-numero {
            font-size: 2rem;
            font-weight: 900;
            line-height: 1;
            color: var(--c-ink);
            letter-spacing: -0.02em;
        }

        /* Status badge — override default size for this view */
        .mesa-estado-badge { font-size: .7rem !important; }

        /* Meta info row */
        .mesa-meta {
            display: flex;
            flex-direction: column;
            gap: .35rem;
        }

        .mesa-meta-item {
            font-size: .8rem;
            color: var(--c-muted);
            display: flex;
            align-items: center;
            gap: .4rem;
        }

        .mesa-meta-item i { width: 1rem; text-align: center; }

        /* Active order info */
        .pedido-info {
            background-color: var(--c-primary-subtle);
            border-radius: var(--r-md);
            padding: .55rem .75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .pedido-id {
            font-size: .8rem;
            color: var(--c-muted);
        }

        .pedido-total {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--c-primary);
        }
    </style>
@endpush
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function() {
            const baseUrl = '{{ rtrim(url('/'), '/') }}';
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const pedidosEditRouteTemplate = '{{ route('pedidos.edit', ['pedido' => ':id']) }}';
            const mesasAbrirRouteTemplate = '{{ route('mesas.abrir', ['mesa' => ':id']) }}';
            const mesaEstadoEndpoint = (id) => `${baseUrl}/mesas/${id}/estado`;
            document.addEventListener('click', function(e) {
                const stopAction = e.target.closest('[data-action="stop-propagation"]');
                if (stopAction) {
                    e.stopPropagation();
                }
                const card = e.target.closest('.mesa-clickeable');
                if (card && !stopAction) {
                    const mesaId = card.getAttribute('data-mesa-id');
                    const pedidoId = card.getAttribute('data-pedido-id');
                    abrirOEditarMesa(mesaId, pedidoId || null);
                }
            });

            function confirmFormSubmission(form, options = {}) {
                const {
                    title,
                    text,
                    confirmButtonText = @json(__('common.yes_button')),
                    cancelButtonText = @json(__('caja.cancel')),
                    onConfirm
                } = options;
                form.addEventListener('submit', function(ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    Swal.fire({
                        title: title || @json(__('common.are_you_sure')),
                        text: text || @json(__('common.cannot_undo_action')),
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText,
                        cancelButtonText
                    }).then(result => {
                        if (result.isConfirmed) {
                            onConfirm ? onConfirm() : form.submit();
                        }
                    });
                });
            }
            document.querySelectorAll('.form-eliminar').forEach(form => {
                confirmFormSubmission(form, {
                    title: @json(__('caja.delete_table_confirm')),
                    text: @json(__('caja.delete_table_warning')),
                    confirmButtonText: @json(__('caja.yes_delete')),
                    onConfirm: () => form.submit()
                });
            });
            document.querySelectorAll('.form-liberar').forEach(form => {
                confirmFormSubmission(form, {
                    title: @json(__('mesas.do_you_want_to_release_table_without_order')),
                    text: @json(__('mesas.order_will_be_cancelled')),
                    confirmButtonText: @json(__('mesas.yes_release')),
                    onConfirm: () => form.submit()
                });
            });
            window.abrirOEditarMesa = function(mesaId, pedidoId) {
                if (!mesaId) return;
                if (pedidoId && pedidoId !== 'null' && pedidoId !== '') {
                    window.location.href = pedidosEditRouteTemplate.replace(':id', pedidoId);
                    return;
                }
                const url = mesasAbrirRouteTemplate.replace(':id', mesaId);
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({})
                }).then(async response => {
                    if (response.redirected) {
                        window.location.href = response.url;
                        return;
                    }
                    const data = await response.json().catch(() => null);
                    if (data && data.success && data.pedido_id) {
                        window.location.href = pedidosEditRouteTemplate.replace(':id', data.pedido_id);
                    } else if (data && data.error) {
                        Swal.fire(@json(__('common.error')), data.error, 'error');
                    } else {
                        location.reload();
                    }
                }).catch(err => {
                    console.error(err);
                    Swal.fire(@json(__('common.error')), @json(__('caja.could_not_open_table')), 'error');
                });
            };
            async function actualizarMesa(mesaId) {
                try {
                    const res = await fetch(mesaEstadoEndpoint(mesaId), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data || !data.mesa) return;
                    const mesa = data.mesa;
                    const mesaCard = document.querySelector(`[data-mesa-id="${mesaId}"]`);
                    if (!mesaCard) return;
                    const estadoBadge = mesaCard.querySelector('.badge');
                    if (estadoBadge) {
                        estadoBadge.textContent = mesa.estado_formateado;
                        estadoBadge.className = `badge badge-${mesa.badge_class} badge-lg`;
                    }
                    const baseClasses = Array.from(mesaCard.classList).filter(c => !c.startsWith('estado-')).join(
                        ' ');
                    mesaCard.className = `${baseClasses} estado-${mesa.estado}`;
                    const pedidoInfo = mesaCard.querySelector('.pedido-info');
                    const tienePedido = mesa.pedido_activo && parseFloat(mesa.pedido_activo.total) > 0;
                    if (tienePedido) {
                        const html = `
                            <p class="mb-1">
                                <small class="text-muted">
                                    <i class="fas fa-receipt"></i> Pedido #${mesa.pedido_activo.id}
                                </small>
                            </p>
                            <p class="mb-0">
                                <strong class="text-primary">
                                    <i class="fas fa-dollar-sign"></i>
                                    ${parseFloat(mesa.pedido_activo.total).toFixed(2)}
                                </strong>
                            </p>
                        `;
                        if (!pedidoInfo) {
                            const cardBody = mesaCard.querySelector('.card-body');
                            const div = document.createElement('div');
                            div.className = 'mt-3 p-2 bg-light rounded pedido-info';
                            div.innerHTML = html;
                            cardBody.appendChild(div);
                        } else {
                            pedidoInfo.innerHTML = html;
                        }
                    } else if (pedidoInfo) {
                        pedidoInfo.remove();
                    }
                    if (mesa.pedido_activo && mesa.pedido_activo.id) {
                        mesaCard.setAttribute('data-pedido-id', mesa.pedido_activo.id);
                    } else {
                        mesaCard.removeAttribute('data-pedido-id');
                    }
                } catch (err) {
                    console.error(@json(__('caja.error_updating_table')), mesaId, err);
                }
            }
            let actualizacionIndex = 0;
            const BATCH_SIZE = 2;
            const INTERVAL_MS = 3000;
            setInterval(() => {
                const mesas = Array.from(document.querySelectorAll('[data-mesa-id]'));
                if (mesas.length === 0) return;
                for (let i = 0; i < BATCH_SIZE; i++) {
                    const idx = (actualizacionIndex + i) % mesas.length;
                    const mesaCard = mesas[idx];
                    const mesaId = mesaCard.getAttribute('data-mesa-id');
                    if (mesaId) actualizarMesa(mesaId);
                }
                actualizacionIndex = (actualizacionIndex + BATCH_SIZE) % Math.max(1, mesas.length);
            }, INTERVAL_MS);
            if (typeof BroadcastChannel !== 'undefined') {
                try {
                    const channel = new BroadcastChannel('mesas-update');
                    channel.addEventListener('message', function(event) {
                        if (event.data && event.data.mesa_id) {
                            actualizarMesa(event.data.mesa_id).then(() => {
                                const mesaCard = document.querySelector(
                                    `[data-mesa-id="${event.data.mesa_id}"]`);
                                if (mesaCard && event.data.flash) {
                                    mesaCard.classList.add('mesa-flash');
                                    setTimeout(() => mesaCard.classList.remove('mesa-flash'), 1200);
                                }
                            });
                        }
                    });
                } catch (e) {
                    console.warn(@json(__('caja.broadcast_channel_not_available')), e);
                }
            }
        })();
    </script>
@endpush

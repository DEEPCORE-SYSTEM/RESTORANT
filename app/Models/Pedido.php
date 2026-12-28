<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pedido extends Model
{
    public const ESTADOS_ACTIVOS = [
        'borrador',
        'en_preparacion',
        'lista',
        'pendiente_pago',
        'parcialmente_pagado',
    ];

    protected $fillable = [
        'mesa_id',
        'user_id',  // Usuario que creó el pedido (mesero, cajero, admin, etc.)
        'cliente_id',
        'estado',
        'subtotal',
        'impuesto',
        'descuento',
        'total',
        'tipo_documento',
        'observaciones',
        'enviado_a_cocina_at',
        'completado_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total' => 'decimal:2',
            'enviado_a_cocina_at' => 'datetime',
            'completado_at' => 'datetime',
        ];
    }


    public function mesa()
    {
        return $this->belongsTo(Mesa::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @deprecated Usar usuario() en su lugar
     * Alias para compatibilidad temporal con vistas/código legacy
     */
    public function mesero()
    {
        return $this->usuario();
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function detalles()
    {
        return $this->hasMany(DetallePedido::class);
    }

    public function comandas()
    {
        return $this->hasMany(Comanda::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    public function factura()
    {
        return $this->hasOne(Factura::class);
    }


    public function calcularTotal()
    {
        $this->load('detalles');

        $bruto = (float) $this->detalles->sum(function ($detalle) {
            return max(0, (float) $detalle->subtotal - (float) $detalle->descuento);
        });

        $porcentajeImpuesto = (float) \App\Models\Configuracion::obtener('porcentaje_impuesto', 18) / 100;
        $incluirImpuesto = filter_var(
            \App\Models\Configuracion::obtener('incluir_impuesto_precio', false),
            FILTER_VALIDATE_BOOLEAN
        );

        $descuentoGlobal = max(0, (float) $this->descuento);

        if ($incluirImpuesto && $porcentajeImpuesto > 0) {
            $total = max(0, round($bruto - $descuentoGlobal, 2));
            $subtotal = round($total / (1 + $porcentajeImpuesto), 2);
            $impuesto = round($total - $subtotal, 2);
        } else {
            $subtotal = round($bruto, 2);
            $impuesto = round($subtotal * $porcentajeImpuesto, 2);
            $total = max(0, round($subtotal + $impuesto - $descuentoGlobal, 2));
        }

        DB::table('pedidos')
            ->where('id', $this->id)
            ->update([
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $total,
                'updated_at' => now(),
            ]);

        $this->subtotal = $subtotal;
        $this->impuesto = $impuesto;
        $this->total = $total;
    }

    public function getBadgeClassAttribute()
    {
        return match ($this->estado) {
            'borrador' => 'secondary',
            'en_preparacion' => 'warning',
            'lista' => 'success',
            'pendiente_pago' => 'info',
            'pagado' => 'success',
            default => 'info',
        };
    }

    public function getEstadoFormateadoAttribute()
    {
        return match ($this->estado) {
            'borrador' => __('pedidos.draft'),
            'en_preparacion' => __('mesas.in_preparation'),
            'lista' => __('mesas.ready'),
            'pendiente_pago' => __('mesas.pending_payment'),
            'parcialmente_pagado' => __('pedidos.partially_paid'),
            'pagado' => __('mesas.paid'),
            'cancelado' => __('pedidos.cancelled'),
            'cancelado_sin_consumo' => __('pedidos.cancelled_no_consumption'),
            'anulado' => __('pedidos.voided'),
            default => ucfirst(str_replace('_', ' ', (string) $this->estado)),
        };
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ESTADOS_ACTIVOS);
    }

    public function getProductosSinEnviar($cocinaActiva = true, $barraActiva = true)
    {
        $this->loadMissing('detalles.producto', 'detalles.detallesComanda');

        return $this->detalles->filter(function ($detalle) use ($cocinaActiva, $barraActiva) {
            if ($detalle->detallesComanda->isNotEmpty()) {
                return false;
            }

            $area = $this->obtenerAreaProduccion($detalle->producto);
            $esBarra = $area === 'barra';

            if (!$cocinaActiva && !$barraActiva) {
                return false;
            }

            if (!$cocinaActiva && !$esBarra) {
                return false;
            }

            if (!$barraActiva && $esBarra) {
                return false;
            }

            return true;
        });
    }


    private function obtenerAreaProduccion($producto): string
    {
        if ($producto->area_produccion && $producto->area_produccion !== 'sin_area') {
            return $producto->area_produccion;
        }

        if ($producto->categoria) {
            $tipoCategoria = $producto->categoria->tipo;
            if ($tipoCategoria === 'barra') {
                return 'barra';
            } elseif ($tipoCategoria === 'ambos') {
                return 'cocina';
            }
        }

        return 'cocina';
    }


    public function todosLosProductosEstanListos()
    {
        $cocinaHabilitada = filter_var(\App\Models\Configuracion::obtener('cocina_habilitada', true), FILTER_VALIDATE_BOOLEAN);
        $barraHabilitada = filter_var(\App\Models\Configuracion::obtener('barra_habilitada', true), FILTER_VALIDATE_BOOLEAN);


        if (!$cocinaHabilitada && !$barraHabilitada) {
            return true;
        }

        $pedidoId = $this->id;



        $tieneComandasPendientes = DB::table('detalle_comanda as dc')
            ->join('detalle_pedido as dp', 'dc.detalle_pedido_id', '=', 'dp.id')
            ->join('productos as p', 'dp.producto_id', '=', 'p.id')
            ->leftJoin('categorias as c', 'p.categoria_id', '=', 'c.id')
            ->where('dp.pedido_id', $pedidoId)
            ->whereIn('dc.estado', ['pendiente', 'preparando'])
            ->where(function ($q) use ($cocinaHabilitada, $barraHabilitada) {
                if ($cocinaHabilitada && !$barraHabilitada) {
                    $q->where(function ($subQ) {
                        $subQ->where(function ($sq) {
                            $sq->where('p.area_produccion', '!=', 'barra')
                                ->where(function ($ssq) {
                                    $ssq->whereNotNull('p.area_produccion')
                                        ->where('p.area_produccion', '!=', 'sin_area');
                                });
                        })->orWhere(function ($sq) {
                            $sq->where(function ($ssq) {
                                $ssq->whereNull('p.area_produccion')
                                    ->orWhere('p.area_produccion', 'sin_area');
                            })->where(function ($ssq) {
                                $ssq->where('c.tipo', '!=', 'barra')
                                    ->orWhereNull('c.tipo');
                            });
                        });
                    });
                } elseif (!$cocinaHabilitada && $barraHabilitada) {
                    $q->where(function ($subQ) {
                        $subQ->where('p.area_produccion', 'barra')
                            ->orWhere(function ($sq) {
                                $sq->where(function ($ssq) {
                                    $ssq->whereNull('p.area_produccion')
                                        ->orWhere('p.area_produccion', 'sin_area');
                                })->where('c.tipo', 'barra');
                            });
                    });
                }
            })
            ->exists();

        if ($tieneComandasPendientes) {
            return false;
        }


        $productosSinComanda = DB::table('detalle_pedido as dp')
            ->join('productos as p', 'dp.producto_id', '=', 'p.id')
            ->leftJoin('categorias as c', 'p.categoria_id', '=', 'c.id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('detalle_comanda as dc')
                    ->whereColumn('dc.detalle_pedido_id', 'dp.id');
            })
            ->where('dp.pedido_id', $pedidoId)
            ->where('dp.estado', '!=', 'listo')
            ->where(function ($q) use ($cocinaHabilitada, $barraHabilitada) {
                if ($cocinaHabilitada && !$barraHabilitada) {
                    $q->where(function ($subQ) {
                        $subQ->where(function ($sq) {
                            $sq->where('p.area_produccion', '!=', 'barra')
                                ->where(function ($ssq) {
                                    $ssq->whereNotNull('p.area_produccion')
                                        ->where('p.area_produccion', '!=', 'sin_area');
                                });
                        })->orWhere(function ($sq) {
                            $sq->where(function ($ssq) {
                                $ssq->whereNull('p.area_produccion')
                                    ->orWhere('p.area_produccion', 'sin_area');
                            })->where(function ($ssq) {
                                $ssq->where('c.tipo', '!=', 'barra')
                                    ->orWhereNull('c.tipo');
                            });
                        });
                    });
                } elseif (!$cocinaHabilitada && $barraHabilitada) {
                    $q->where(function ($subQ) {
                        $subQ->where('p.area_produccion', 'barra')
                            ->orWhere(function ($sq) {
                                $sq->where(function ($ssq) {
                                    $ssq->whereNull('p.area_produccion')
                                        ->orWhere('p.area_produccion', 'sin_area');
                                })->where('c.tipo', 'barra');
                            });
                    });
                }
            })
            ->exists();

        return !$productosSinComanda;
    }


    public function obtenerMensajeProductosPendientes()
    {
        $cocinaHabilitada = filter_var(\App\Models\Configuracion::obtener('cocina_habilitada', true), FILTER_VALIDATE_BOOLEAN);
        $barraHabilitada = filter_var(\App\Models\Configuracion::obtener('barra_habilitada', true), FILTER_VALIDATE_BOOLEAN);

        if (!$cocinaHabilitada && !$barraHabilitada) {
            return null;
        }

        $pedidoId = $this->id;


        $condicionArea = function ($query) use ($cocinaHabilitada, $barraHabilitada) {
            if ($cocinaHabilitada && !$barraHabilitada) {
                $query->where(function ($q) {
                    $q->where(function ($sq) {
                        $sq->where('p.area_produccion', '!=', 'barra')
                            ->where(function ($ssq) {
                                $ssq->whereNotNull('p.area_produccion')
                                    ->where('p.area_produccion', '!=', 'sin_area');
                            });
                    })->orWhere(function ($sq) {
                        $sq->where(function ($ssq) {
                            $ssq->whereNull('p.area_produccion')
                                ->orWhere('p.area_produccion', 'sin_area');
                        })->where(function ($ssq) {
                            $ssq->where('c.tipo', '!=', 'barra')
                                ->orWhereNull('c.tipo');
                        });
                    });
                });
            } elseif (!$cocinaHabilitada && $barraHabilitada) {
                $query->where(function ($q) {
                    $q->where('p.area_produccion', 'barra')
                        ->orWhere(function ($sq) {
                            $sq->where(function ($ssq) {
                                $ssq->whereNull('p.area_produccion')
                                    ->orWhere('p.area_produccion', 'sin_area');
                            })->where('c.tipo', 'barra');
                        });
                });
            }
        };


        $productosConComandas = DB::table('detalle_comanda as dc')
            ->join('detalle_pedido as dp', 'dc.detalle_pedido_id', '=', 'dp.id')
            ->join('productos as p', 'dp.producto_id', '=', 'p.id')
            ->leftJoin('categorias as c', 'p.categoria_id', '=', 'c.id')
            ->where('dp.pedido_id', $pedidoId)
            ->whereIn('dc.estado', ['pendiente', 'preparando'])
            ->where($condicionArea)
            ->select('p.nombre', 'dc.estado')
            ->get()
            ->groupBy('estado');

        $productosPendientes = isset($productosConComandas['pendiente'])
            ? $productosConComandas['pendiente']->pluck('nombre')->unique()->values()->toArray()
            : [];
        $productosEnPreparacion = isset($productosConComandas['preparando'])
            ? $productosConComandas['preparando']->pluck('nombre')->unique()->values()->toArray()
            : [];


        $productosSinEnviar = DB::table('detalle_pedido as dp')
            ->join('productos as p', 'dp.producto_id', '=', 'p.id')
            ->leftJoin('categorias as c', 'p.categoria_id', '=', 'c.id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('detalle_comanda as dc')
                    ->whereColumn('dc.detalle_pedido_id', 'dp.id');
            })
            ->where('dp.pedido_id', $pedidoId)
            ->where('dp.estado', '!=', 'listo')
            ->where($condicionArea)
            ->select('p.nombre')
            ->distinct()
            ->pluck('nombre')
            ->toArray();

        if (empty($productosPendientes) && empty($productosEnPreparacion) && empty($productosSinEnviar)) {
            return null;
        }

        $mensaje = __('caja.cannot_process_pending_products_prefix') . ' ';
        $detalles = [];

        if (!empty($productosSinEnviar)) {
            $detalles[] = __('caja.pending_unsent_items', [
                'count' => count($productosSinEnviar),
                'items' => implode(', ', array_slice($productosSinEnviar, 0, 5)) . (count($productosSinEnviar) > 5 ? '...' : ''),
            ]);
        }

        if (!empty($productosPendientes)) {
            $detalles[] = __('caja.pending_kitchen_items', [
                'count' => count($productosPendientes),
                'items' => implode(', ', array_slice($productosPendientes, 0, 5)) . (count($productosPendientes) > 5 ? '...' : ''),
            ]);
        }

        if (!empty($productosEnPreparacion)) {
            $detalles[] = __('caja.preparing_items', [
                'count' => count($productosEnPreparacion),
                'items' => implode(', ', array_slice($productosEnPreparacion, 0, 5)) . (count($productosEnPreparacion) > 5 ? '...' : ''),
            ]);
        }

        return $mensaje . implode('; ', $detalles);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\NotificacionCaja;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Services\Notificacion\NotificacionCajaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificacionesCajaController extends Controller
{
    public function __construct(
        private readonly NotificacionCajaService $notificacionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $turnoCajaId = $this->resolverTurnoActivoId();
        $limit = min(max((int) $request->integer('limit', 25), 1), 100);

        if ($request->has('after_id')) {
            $afterId = max(0, (int) $request->query('after_id', 0));
            $eventos = $this->notificacionService
                ->obtenerDesdeCursor($afterId, $limit, $turnoCajaId)
                ->map(fn (NotificacionCaja $n) => $n->toBroadcastPayload())
                ->values()
                ->all();

            $nuevoCursor = ! empty($eventos)
                ? (int) end($eventos)['id']
                : $afterId;

            $noLeidasQuery = NotificacionCaja::paraCanal(NotificacionCaja::CANAL_CAJA)->noLeidas();
            if ($turnoCajaId !== null) {
                $noLeidasQuery->where(function ($q) use ($turnoCajaId) {
                    $q->where('turno_caja_id', $turnoCajaId)
                        ->orWhereNull('turno_caja_id');
                });
            }

            return response()->json([
                'success' => true,
                'last_event_id' => $nuevoCursor,
                'no_leidas' => $noLeidasQuery->count(),
                'eventos' => $eventos,
                'config' => $this->notificacionService->obtenerConfiguracionNotificaciones(),
            ]);
        }

        $resumen = $this->notificacionService->obtenerResumenCaja($limit, $turnoCajaId);

        return response()->json(array_merge(['success' => true], $resumen));
    }

    public function stream(Request $request): StreamedResponse
    {
        $headerCursor = $request->header('Last-Event-ID');
        $cursorInicial = $headerCursor !== null && is_numeric($headerCursor)
            ? max(0, (int) $headerCursor)
            : max(0, (int) $request->query('last_event_id', 0));

        $turnoCajaId = $this->resolverTurnoActivoId();
        $singlePass = $request->boolean('once')
            || app()->runningUnitTests()
            || (PHP_SAPI === 'cli-server' && (int) getenv('PHP_CLI_SERVER_WORKERS') <= 1);

        $duracionMaxSegundos = $singlePass ? 0 : 15;
        $intervaloMicrosegundos = 500_000; // 500 ms

        return new StreamedResponse(function () use ($cursorInicial, $turnoCajaId, $duracionMaxSegundos, $intervaloMicrosegundos) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_write_close();
            }

            if (function_exists('ignore_user_abort')) {
                @ignore_user_abort(true);
            }

            echo "retry: 1500\n\n";
            $this->flushOutput();

            $cursor = $cursorInicial;
            $inicio = microtime(true);
            $ultimoHeartbeat = $inicio;

            do {
                if (connection_aborted()) {
                    break;
                }

                $eventos = $this->notificacionService->obtenerDesdeCursor($cursor, 50, $turnoCajaId);

                foreach ($eventos as $notificacion) {
                    $payload = $notificacion->toBroadcastPayload();
                    $cursor = (int) $notificacion->id;

                    echo "id: {$cursor}\n";
                    echo "event: caja.notificacion\n";
                    echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                }

                if ($eventos->isNotEmpty()) {
                    $this->flushOutput();
                }

                $ahora = microtime(true);
                if ($duracionMaxSegundos <= 0 || ($ahora - $inicio) >= $duracionMaxSegundos) {
                    echo ": heartbeat {$cursor}\n\n";
                    $this->flushOutput();
                    break;
                }

                if (($ahora - $ultimoHeartbeat) >= 5.0) {
                    echo ": heartbeat {$cursor}\n\n";
                    $this->flushOutput();
                    $ultimoHeartbeat = $ahora;
                }

                usleep($intervaloMicrosegundos);
            } while (true);
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function marcarLeida(NotificacionCaja $notificacion): JsonResponse
    {
        $usuario = Auth::user();
        $actualizada = $this->notificacionService->marcarLeida($notificacion, $usuario);
        $turnoCajaId = $this->resolverTurnoActivoId();

        $noLeidasQuery = NotificacionCaja::paraCanal(NotificacionCaja::CANAL_CAJA)->noLeidas();
        if ($turnoCajaId !== null) {
            $noLeidasQuery->where(function ($q) use ($turnoCajaId) {
                $q->where('turno_caja_id', $turnoCajaId)
                    ->orWhereNull('turno_caja_id');
            });
        }

        return response()->json([
            'success' => true,
            'notificacion' => $actualizada->toBroadcastPayload(),
            'no_leidas' => $noLeidasQuery->count(),
        ]);
    }

    public function marcarTodasLeidas(): JsonResponse
    {
        $usuario = Auth::user();
        $turnoCajaId = $this->resolverTurnoActivoId();
        $actualizadas = $this->notificacionService->marcarTodasLeidas($usuario, $turnoCajaId);

        return response()->json([
            'success' => true,
            'actualizadas' => $actualizadas,
            'no_leidas' => 0,
        ]);
    }

    public function estadoMesas(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'mesas' => $this->notificacionService->obtenerSnapshotTodasLasMesas(),
            'timestamp' => now()->toISOString(),
        ]);
    }

    public function resumenVivo(): JsonResponse
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        if (! $turnoCaja) {
            return response()->json([
                'success' => true,
                'caja_abierta' => false,
            ]);
        }

        $totalVentas = (float) $turnoCaja->pagos()->sum('monto');
        $totalGastos = (float) $turnoCaja->gastos()->sum('monto');
        $totalPedidos = Pedido::whereHas('pagos', function ($query) use ($turnoCaja) {
            $query->where('turno_caja_id', $turnoCaja->id);
        })->where('estado', 'pagado')->count();

        $historialVentas = Pedido::with(['mesa', 'usuario', 'cliente', 'pagos' => function ($query) use ($turnoCaja) {
            $query->where('turno_caja_id', $turnoCaja->id);
        }])
            ->where('estado', 'pagado')
            ->whereHas('pagos', function ($query) use ($turnoCaja) {
                $query->where('turno_caja_id', $turnoCaja->id);
            })
            ->orderBy('updated_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function (Pedido $venta) use ($turnoCaja): array {
                $pagosTurno = $venta->pagos->where('turno_caja_id', $turnoCaja->id);

                return [
                    'id' => $venta->id,
                    'mesa_numero' => $venta->mesa?->numero,
                    'mesero_nombre' => $venta->usuario?->name ?? '-',
                    'cliente_nombre' => $venta->cliente?->nombre_completo,
                    'total' => round((float) $venta->total, 2),
                    'metodos_pago' => $pagosTurno->pluck('metodo_pago')->unique()->values()->all(),
                    'fecha_hora' => $venta->updated_at->format('d/m/Y H:i:s'),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'caja_abierta' => true,
            'monto_apertura' => round((float) $turnoCaja->monto_apertura, 2),
            'total_ventas' => round($totalVentas, 2),
            'total_pedidos' => $totalPedidos,
            'total_gastos' => round($totalGastos, 2),
            'historial_ventas' => $historialVentas,
        ]);
    }

    private function resolverTurnoActivoId(): ?int
    {
        return TurnoCaja::getTurnoAbierto()?->id
            ?? TurnoCaja::getCualquierCajaAbierta()?->id;
    }

    private function flushOutput(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        @flush();
    }
}

<?php

namespace Tests\Feature;

use App\Events\ComandaGenerada;
use App\Events\NotificacionCajaBroadcasted;
use App\Listeners\RegistrarNotificacionCajaListener;
use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Mesa;
use App\Models\NotificacionCaja;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Models\User;
use App\Services\Notificacion\NotificacionCajaService;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificacionesTiempoRealCajaTest extends TestCase
{
    use RefreshDatabase;

    private User $cajero;
    private User $mesero;
    private User $cocinero;
    private TurnoCaja $turno;
    private Mesa $mesa;
    private Producto $productoCocina;
    private Producto $productoBarra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisosSeeder::class);

        Configuracion::establecer('greenter_habilitado', 'false', 'boolean', null, 'facturacion_electronica');
        Configuracion::establecer('cocina_habilitada', 'true', 'boolean', null, 'operacion');
        Configuracion::establecer('barra_habilitada', 'true', 'boolean', null, 'operacion');
        Configuracion::establecer('porcentaje_impuesto', '0', 'number', null, 'impuestos');
        Configuracion::establecer('incluir_impuesto_precio', 'false', 'boolean', null, 'impuestos');
        Configuracion::establecer('notificar_nuevo_pedido', 'true', 'boolean', null, 'notificaciones');
        Configuracion::establecer('notificar_pedido_listo', 'true', 'boolean', null, 'notificaciones');
        Configuracion::establecer('sonido_notificacion', 'true', 'boolean', null, 'notificaciones');

        $this->cajero = $this->crearUsuarioConRol('cajero', 'Cajero Principal');
        $this->mesero = $this->crearUsuarioConRol('mesero', 'Mesero Juan');
        $this->cocinero = $this->crearUsuarioConRol('cocina', 'Chef Ana');

        $this->turno = TurnoCaja::create([
            'cajero_id' => $this->cajero->id,
            'monto_apertura' => 150.00,
            'fecha_apertura' => now(),
            'estado' => 'abierta',
        ]);

        $this->mesa = Mesa::create([
            'numero' => 'M-07',
            'capacidad' => 4,
            'ubicacion' => 'Salón',
            'estado' => 'libre',
            'activa' => true,
        ]);

        $catCocina = Categoria::create(['nombre' => 'Pizzas', 'activa' => true, 'orden' => 1, 'tipo' => 'cocina']);
        $catBarra = Categoria::create(['nombre' => 'Bebidas', 'activa' => true, 'orden' => 2, 'tipo' => 'barra']);

        $this->productoCocina = Producto::create([
            'categoria_id' => $catCocina->id,
            'area_produccion' => 'cocina',
            'nombre' => 'Pizza Pepperoni',
            'precio' => 45.00,
            'tiempo_preparacion' => 12,
            'activo' => true,
            'disponible' => true,
            'es_para_venta' => true,
            'controlar_stock' => false,
        ]);

        $this->productoBarra = Producto::create([
            'categoria_id' => $catBarra->id,
            'area_produccion' => 'barra',
            'nombre' => 'Chicha Morada',
            'precio' => 12.00,
            'tiempo_preparacion' => 3,
            'activo' => true,
            'disponible' => true,
            'es_para_venta' => true,
            'controlar_stock' => false,
        ]);
    }

    private function crearUsuarioConRol(string $rol, string $nombre): User
    {
        $user = User::factory()->create([
            'name' => $nombre,
            'activo' => true,
            'password' => Hash::make('Password123'),
        ]);
        $user->assignRole($rol);

        return $user;
    }

    public function test_mesero_envia_comanda_y_genera_notificacion_determinista_y_broadcast_para_caja(): void
    {
        Event::fake([NotificacionCajaBroadcasted::class]);

        $this->actingAs($this->mesero)
            ->postJson(route('mesas.abrir', $this->mesa))
            ->assertOk();

        $pedido = Pedido::where('mesa_id', $this->mesa->id)->firstOrFail();

        $this->actingAs($this->mesero)
            ->postJson(route('pedidos.agregar-producto', $pedido), [
                'producto_id' => $this->productoCocina->id,
                'cantidad' => 1,
            ])->assertOk();

        $this->actingAs($this->mesero)
            ->postJson(route('pedidos.agregar-producto', $pedido), [
                'producto_id' => $this->productoBarra->id,
                'cantidad' => 2,
            ])->assertOk();

        $this->actingAs($this->mesero)
            ->postJson(route('pedidos.enviar-cocina', $pedido))
            ->assertOk()
            ->assertJsonPath('success', true);

        $notificacion = NotificacionCaja::where('tipo', NotificacionCaja::TIPO_COMANDA_GENERADA)
            ->where('pedido_id', $pedido->id)
            ->first();

        $this->assertNotNull($notificacion);
        $this->assertSame($this->turno->id, $notificacion->turno_caja_id);
        $this->assertSame($this->mesa->id, $notificacion->mesa_id);
        $this->assertSame($this->mesero->id, $notificacion->emisor_id);
        $this->assertTrue($notificacion->mostrar_alerta);
        $this->assertSame('alta', $notificacion->prioridad);
        $this->assertStringContainsString('M-07', $notificacion->titulo);
        $this->assertStringContainsString('Mesero Juan', $notificacion->mensaje);
        $this->assertSame('en_preparacion', $notificacion->payload['mesa']['estado']);
        $this->assertEquals(69.00, (float) $notificacion->payload['mesa']['pedido_activo']['total']);
        $this->assertSame('Mesero Juan', $notificacion->payload['mesa']['pedido_activo']['mesero_nombre']);
        $this->assertCount(2, $notificacion->payload['comandas']);

        Event::assertDispatched(NotificacionCajaBroadcasted::class, function (NotificacionCajaBroadcasted $broadcasted) use ($notificacion) {
            if ($broadcasted->notificacion->id !== $notificacion->id) {
                return false;
            }
            $channels = array_map(fn ($ch) => $ch->name, $broadcasted->broadcastOn());

            return $broadcasted->broadcastAs() === 'caja.notificacion'
                && in_array('private-caja.notificaciones', $channels, true)
                && in_array('private-mesas.actualizaciones', $channels, true)
                && in_array('private-cocina.comandas', $channels, true)
                && in_array('private-barra.comandas', $channels, true);
        });
    }

    public function test_entrega_es_estrictamente_idempotente_ante_reintentos_del_listener(): void
    {
        Event::fake([NotificacionCajaBroadcasted::class]);

        $pedido = Pedido::create([
            'mesa_id' => $this->mesa->id,
            'user_id' => $this->mesero->id,
            'estado' => 'en_preparacion',
            'subtotal' => 45,
            'impuesto' => 0,
            'descuento' => 0,
            'total' => 45,
            'enviado_a_cocina_at' => now(),
        ]);

        $comanda = \App\Models\Comanda::create([
            'pedido_id' => $pedido->id,
            'numero_comanda' => 1,
            'tipo' => 'cocina',
            'estado' => 'pendiente',
            'enviada_at' => now(),
        ]);

        $comandasCreadas = [
            ['id' => $comanda->id, 'tipo' => 'cocina', 'numero' => $comanda->numero_comanda, 'area' => 'cocina', 'cantidad_items' => 1],
        ];

        $event = new ComandaGenerada($pedido, $comandasCreadas, 'cocina #1', $this->mesero->id);
        $listener = app(RegistrarNotificacionCajaListener::class);

        $listener->handleComandaGenerada($event);
        $listener->handleComandaGenerada($event);
        $listener->handleComandaGenerada($event);

        $this->assertSame(
            1,
            NotificacionCaja::where('event_key', $event->eventKey)->count(),
            'Reintentar el mismo evento no debe duplicar notificaciones en BD'
        );

        Event::assertDispatchedTimes(NotificacionCajaBroadcasted::class, 1);
    }

    public function test_rollback_transaccional_no_emite_notificaciones_fantasma(): void
    {
        $pedido = Pedido::create([
            'mesa_id' => $this->mesa->id,
            'user_id' => $this->mesero->id,
            'estado' => 'borrador',
            'subtotal' => 45,
            'impuesto' => 0,
            'descuento' => 0,
            'total' => 45,
        ]);

        $conteoInicial = NotificacionCaja::count();

        try {
            DB::transaction(function () use ($pedido) {
                DB::afterCommit(fn () => ComandaGenerada::dispatch(
                    $pedido,
                    [['id' => 999, 'tipo' => 'cocina', 'numero' => 99, 'area' => 'cocina']],
                    'cocina #99',
                    $this->mesero->id
                ));

                throw new \RuntimeException('Fallo simulado antes de commit');
            });
        } catch (\RuntimeException) {
            // Esperado
        }

        $this->assertSame($conteoInicial, NotificacionCaja::count());
    }

    public function test_flujo_completo_genera_cursor_monotonico_y_sincroniza_stream_sse_y_api(): void
    {
        // 1. Mesero abre mesa, agrega pizza y envía comanda
        $this->actingAs($this->mesero)->postJson(route('mesas.abrir', $this->mesa))->assertOk();
        $pedido = Pedido::where('mesa_id', $this->mesa->id)->firstOrFail();

        $this->actingAs($this->mesero)->postJson(route('pedidos.agregar-producto', $pedido), [
            'producto_id' => $this->productoCocina->id,
            'cantidad' => 1,
        ])->assertOk();

        $this->actingAs($this->mesero)->postJson(route('pedidos.enviar-cocina', $pedido))->assertOk();

        $notifComanda = NotificacionCaja::where('tipo', NotificacionCaja::TIPO_COMANDA_GENERADA)->firstOrFail();

        // 2. Cajero consulta SSE desde cursor 0 -> recibe comanda generada
        $sseInicial = $this->actingAs($this->cajero)
            ->get(route('caja.notificaciones.stream', ['last_event_id' => 0, 'once' => 1]));

        $sseInicial->assertOk();
        $this->assertStringContainsString('text/event-stream', (string) $sseInicial->headers->get('Content-Type'));
        $contenidoInicial = $sseInicial->streamedContent();
        $this->assertStringContainsString("id: {$notifComanda->id}", $contenidoInicial);
        $this->assertStringContainsString('event: caja.notificacion', $contenidoInicial);
        $this->assertStringContainsString('comanda_generada', $contenidoInicial);

        $cursorDespuesComanda = (int) NotificacionCaja::max('id');

        // 3. Cocina marca listo -> dispara PedidoListoParaCobro; luego mesero solicita cuenta -> CuentaSolicitada
        $detalleComanda = $pedido->comandas()->firstOrFail()->detalles()->firstOrFail();
        $this->actingAs($this->cocinero)->post(route('cocina.marcar-listo', $detalleComanda))->assertRedirect();
        $this->actingAs($this->mesero)->post(route('pedidos.solicitar-cuenta', $pedido))->assertRedirect();

        // 4. Cajero reanuda SSE enviando Last-Event-ID -> solo llegan los eventos posteriores en orden determinista
        $sseReanudado = $this->actingAs($this->cajero)
            ->withHeader('Last-Event-ID', (string) $cursorDespuesComanda)
            ->get(route('caja.notificaciones.stream', ['once' => 1]));

        $sseReanudado->assertOk();
        $contenidoReanudado = $sseReanudado->streamedContent();
        $this->assertStringNotContainsString("id: {$notifComanda->id}\n", $contenidoReanudado);
        $this->assertStringContainsString('pedido_listo', $contenidoReanudado);
        $this->assertStringContainsString('cuenta_solicitada', $contenidoReanudado);

        // 5. Fallback JSON incremental con after_id devuelve exactamente los nuevos en orden ascendente
        $resIncremental = $this->actingAs($this->cajero)
            ->getJson(route('caja.notificaciones.index', ['after_id' => $cursorDespuesComanda]))
            ->assertOk()
            ->assertJsonPath('success', true);

        $tipos = array_column($resIncremental->json('eventos'), 'tipo');
        $this->assertSame([
            NotificacionCaja::TIPO_PEDIDO_LISTO,
            NotificacionCaja::TIPO_CUENTA_SOLICITADA,
        ], $tipos);

        $ultimoEvento = $resIncremental->json('eventos.1');
        $this->assertTrue($ultimoEvento['payload']['mesa']['pedido_activo']['puede_pagar']);
        $this->assertSame('pagando', $ultimoEvento['payload']['mesa']['estado']);

        // 6. Marcar individual y masivo como leídas
        $this->actingAs($this->cajero)
            ->postJson(route('caja.notificaciones.leer', $notifComanda))
            ->assertOk()
            ->assertJsonPath('notificacion.leida', true);

        $this->actingAs($this->cajero)
            ->postJson(route('caja.notificaciones.leer-todas'))
            ->assertOk()
            ->assertJsonPath('no_leidas', 0);

        // 7. Pago completado sincroniza mesa a libre en el stream
        $cursorAntesPago = (int) NotificacionCaja::max('id');
        $this->actingAs($this->cajero)
            ->postJson(route('caja.procesar-pago', $pedido), [
                'tipo_documento' => 'boleta',
                'metodo_pago' => 'efectivo',
                'monto' => 45,
            ])
            ->assertOk();

        $eventosPostPago = $this->actingAs($this->cajero)
            ->getJson(route('caja.notificaciones.index', ['after_id' => $cursorAntesPago]))
            ->assertOk()
            ->json('eventos');

        $eventoPago = collect($eventosPostPago)->firstWhere('tipo', NotificacionCaja::TIPO_PAGO_COMPLETADO);
        $this->assertNotNull($eventoPago);
        $this->assertSame('libre', $eventoPago['payload']['mesa']['estado']);
        $this->assertNull($eventoPago['payload']['mesa']['pedido_activo']);

        // 8. Endpoint batch estadoMesas devuelve snapshot completo
        $this->actingAs($this->cajero)
            ->getJson(route('caja.mesas-estado'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mesas.0.id', $this->mesa->id)
            ->assertJsonPath('mesas.0.estado', 'libre');
    }

    public function test_configuracion_silenciar_alerta_mantiene_sincronizacion_de_estado(): void
    {
        Configuracion::establecer('notificar_nuevo_pedido', 'false', 'boolean', null, 'notificaciones');

        $this->actingAs($this->mesero)->postJson(route('mesas.abrir', $this->mesa))->assertOk();
        $pedido = Pedido::where('mesa_id', $this->mesa->id)->firstOrFail();

        $this->actingAs($this->mesero)->postJson(route('pedidos.agregar-producto', $pedido), [
            'producto_id' => $this->productoCocina->id,
            'cantidad' => 1,
        ])->assertOk();

        $this->actingAs($this->mesero)->postJson(route('pedidos.enviar-cocina', $pedido))->assertOk();

        $notificacion = NotificacionCaja::where('tipo', NotificacionCaja::TIPO_COMANDA_GENERADA)->firstOrFail();
        $this->assertFalse($notificacion->mostrar_alerta);

        // No debe sumar al badge de no leídas, pero SÍ debe llegar al stream para sincronizar estado de mesa
        $resumen = $this->actingAs($this->cajero)
            ->getJson(route('caja.notificaciones.index'))
            ->assertOk();

        $this->assertSame(0, $resumen->json('no_leidas'));

        $delta = $this->actingAs($this->cajero)
            ->getJson(route('caja.notificaciones.index', ['after_id' => 0]))
            ->assertOk();

        $eventoComanda = collect($delta->json('eventos'))->firstWhere('tipo', NotificacionCaja::TIPO_COMANDA_GENERADA);
        $this->assertNotNull($eventoComanda);
        $this->assertFalse($eventoComanda['mostrar_alerta']);
        $this->assertSame('en_preparacion', $eventoComanda['payload']['mesa']['estado']);
    }

    public function test_permisos_restringen_stream_notificaciones_y_canales_broadcasting(): void
    {
        // Invitado redirigido al login
        $this->get(route('caja.notificaciones.index'))->assertRedirect(route('login'));
        $this->get(route('caja.notificaciones.stream'))->assertRedirect(route('login'));

        // Mesero y Cocina bloqueados con 403 en todos los endpoints de notificaciones de caja
        foreach ([$this->mesero, $this->cocinero] as $usuarioSinCaja) {
            $this->actingAs($usuarioSinCaja)->getJson(route('caja.notificaciones.index'))->assertForbidden();
            $this->actingAs($usuarioSinCaja)->get(route('caja.notificaciones.stream', ['once' => 1]))->assertForbidden();
            $this->actingAs($usuarioSinCaja)->postJson(route('caja.notificaciones.leer-todas'))->assertForbidden();
            $this->actingAs($usuarioSinCaja)->getJson(route('caja.mesas-estado'))->assertForbidden();
        }

        // Cajero sí tiene acceso
        $this->actingAs($this->cajero)->getJson(route('caja.notificaciones.index'))->assertOk();
        $this->actingAs($this->cajero)->getJson(route('caja.mesas-estado'))->assertOk();
    }
}

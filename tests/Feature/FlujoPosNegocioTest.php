<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Inventario;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FlujoPosNegocioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisosSeeder::class);

        // Deshabilitar Greenter y KDS para pruebas locales determinísticas salvo donde se pruebe KDS
        Configuracion::establecer('greenter_habilitado', 'false', 'boolean', null, 'facturacion_electronica');
        Configuracion::establecer('porcentaje_impuesto', '18', 'number', null, 'impuestos');
        Configuracion::establecer('incluir_impuesto_precio', 'true', 'boolean', null, 'impuestos');
    }

    private function crearUsuarioConRol(string $rolNombre): User
    {
        $user = User::factory()->create([
            'activo' => true,
            'password' => Hash::make('Password123'),
        ]);
        $user->assignRole($rolNombre);

        return $user;
    }

    public function test_flujo_completo_caja_mesa_pedido_kds_pago_inventario_y_cierre(): void
    {
        $cajero = $this->crearUsuarioConRol('cajero');
        $mesero = $this->crearUsuarioConRol('mesero');
        $cocinero = $this->crearUsuarioConRol('cocina');

        Configuracion::establecer('cocina_habilitada', 'true', 'boolean', null, 'operacion');
        Configuracion::establecer('barra_habilitada', 'false', 'boolean', null, 'operacion');

        // 1. Cajero abre turno de caja con S/. 100
        $this->actingAs($cajero)
            ->post(route('caja.abrir'), [
                'monto_apertura' => 100,
                'observaciones_apertura' => 'Inicio turno',
            ])
            ->assertRedirect(route('caja.index'));

        $turno = TurnoCaja::where('cajero_id', $cajero->id)->where('estado', 'abierta')->firstOrFail();

        // 2. Preparar mesa y producto con stock controlado
        $mesa = Mesa::create(['numero' => '1', 'capacidad' => 4, 'estado' => 'libre', 'activa' => true]);
        $categoria = Categoria::create(['nombre' => 'Pizzas', 'activa' => true, 'orden' => 1, 'tipo' => 'cocina']);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'area_produccion' => 'cocina',
            'nombre' => 'Pizza Margarita',
            'precio' => 40.00,
            'tiempo_preparacion' => 15,
            'activo' => true,
            'disponible' => true,
            'es_para_venta' => true,
            'controlar_stock' => true,
        ]);
        $inventario = Inventario::create([
            'producto_id' => $producto->id,
            'stock_actual' => 10,
            'stock_minimo' => 2,
            'unidad_medida' => 'unidad',
        ]);

        // 3. Mesero abre mesa, agrega 2 pizzas y envía a cocina
        $this->actingAs($mesero)
            ->postJson(route('mesas.abrir', $mesa))
            ->assertOk()
            ->assertJsonPath('success', true);

        $pedido = Pedido::where('mesa_id', $mesa->id)->firstOrFail();

        $this->actingAs($mesero)
            ->postJson(route('pedidos.agregar-producto', $pedido), [
                'producto_id' => $producto->id,
                'cantidad' => 2,
            ])
            ->assertOk();

        $pedido->refresh();
        $this->assertEquals(80.00, (float) $pedido->total);

        $this->actingAs($mesero)
            ->postJson(route('pedidos.enviar-cocina', $pedido))
            ->assertOk();

        // 4. Cocina marca preparando y listo
        $detalleComanda = $pedido->comandas()->firstOrFail()->detalles()->firstOrFail();
        $this->actingAs($cocinero)->post(route('cocina.marcar-preparando', $detalleComanda))->assertRedirect();
        $this->actingAs($cocinero)->post(route('cocina.marcar-listo', $detalleComanda))->assertRedirect();

        // 5. Mesero solicita cuenta
        $this->actingAs($mesero)->post(route('pedidos.solicitar-cuenta', $pedido))->assertRedirect();
        $pedido->refresh();
        $this->assertSame('pendiente_pago', $pedido->estado);

        // 6. Cajero cobra pago mixto: S/. 50 efectivo + S/. 30 yape
        $this->actingAs($cajero)
            ->postJson(route('caja.procesar-pago', $pedido), [
                'tipo_documento' => 'boleta',
                'pagos' => [
                    ['metodo_pago' => 'efectivo', 'monto' => 50],
                    ['metodo_pago' => 'yape', 'monto' => 30],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.pedido_estado', 'pagado');

        // Verificar: stock descontado (10 - 2 = 8), mesa libre, boleta con correlativo B001-00000001
        $this->assertEquals(8.0, (float) $inventario->fresh()->stock_actual);
        $this->assertSame('libre', $mesa->fresh()->estado);
        $factura = Factura::where('pedido_id', $pedido->id)->firstOrFail();
        $this->assertSame('B001-00000001', $factura->numero_factura);

        // 7. Cajero cierra caja: efectivo esperado debe ser 100 (apertura) + 50 (efectivo) = 150 (sin mezclar los 30 de yape)
        $resumen = $this->actingAs($cajero)
            ->getJson(route('caja.resumen-cerrar'))
            ->assertOk()
            ->json('data');

        $this->assertEquals(80.0, (float) $resumen['total_ventas']);
        $this->assertEquals(50.0, (float) $resumen['total_ventas_efectivo']);
        $this->assertEquals(30.0, (float) $resumen['total_ventas_digital']);
        $this->assertEquals(150.0, (float) $resumen['monto_esperado']);

        // Otro cajero NO puede cerrar el turno de este cajero
        $otroCajero = $this->crearUsuarioConRol('cajero');
        $this->actingAs($otroCajero)
            ->post(route('caja.cerrar'), ['monto_cierre' => 150])
            ->assertRedirect(route('caja.abrir-vista'));

        // El cajero dueño sí cierra su turno con diferencia 0
        $this->actingAs($cajero)
            ->post(route('caja.cerrar'), [
                'monto_cierre' => 150,
                'observaciones_cierre' => 'Cuadre exacto',
            ])
            ->assertRedirect(route('caja.abrir-vista'));

        $turno->refresh();
        $this->assertSame('cerrada', $turno->estado);
        $this->assertEquals(150.0, (float) $turno->monto_esperado);
        $this->assertEquals(0.0, (float) $turno->diferencia);
    }

    public function test_correlativos_boleta_son_consecutivos_sin_saltos_y_anulacion_pagada_devuelve_stock_y_dinero(): void
    {
        $supervisor = $this->crearUsuarioConRol('supervisor');

        Configuracion::establecer('cocina_habilitada', 'false', 'boolean', null, 'operacion');
        Configuracion::establecer('barra_habilitada', 'false', 'boolean', null, 'operacion');

        $turno = TurnoCaja::create([
            'cajero_id' => $supervisor->id,
            'monto_apertura' => 200,
            'fecha_apertura' => now(),
            'estado' => 'abierta',
        ]);

        $categoria = Categoria::create(['nombre' => 'Bebidas', 'activa' => true, 'orden' => 1, 'tipo' => 'barra']);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'area_produccion' => 'barra',
            'nombre' => 'Limonada',
            'precio' => 25.00,
            'tiempo_preparacion' => 5,
            'activo' => true,
            'disponible' => true,
            'es_para_venta' => true,
            'controlar_stock' => true,
        ]);
        $inventario = Inventario::create([
            'producto_id' => $producto->id,
            'stock_actual' => 20,
            'stock_minimo' => 2,
            'unidad_medida' => 'unidad',
        ]);

        // Crear pedido #1 (nota_venta), luego pedido #2 (boleta) y pedido #3 (boleta)
        $pedidoNV = Pedido::create(['user_id' => $supervisor->id, 'estado' => 'pendiente_pago', 'subtotal' => 25, 'impuesto' => 0, 'descuento' => 0, 'total' => 25]);
        $pedidoNV->detalles()->create(['producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 25, 'subtotal' => 25, 'descuento' => 0]);

        $this->actingAs($supervisor)
            ->postJson(route('caja.procesar-pago', $pedidoNV), [
                'tipo_documento' => 'nota_venta',
                'metodo_pago' => 'efectivo',
                'monto' => 25,
            ])
            ->assertOk();

        $pedidoB1 = Pedido::create(['user_id' => $supervisor->id, 'estado' => 'pendiente_pago', 'subtotal' => 50, 'impuesto' => 0, 'descuento' => 0, 'total' => 50]);
        $pedidoB1->detalles()->create(['producto_id' => $producto->id, 'cantidad' => 2, 'precio_unitario' => 25, 'subtotal' => 50, 'descuento' => 0]);

        $this->actingAs($supervisor)
            ->postJson(route('caja.procesar-pago', $pedidoB1), [
                'tipo_documento' => 'boleta',
                'metodo_pago' => 'efectivo',
                'monto' => 50,
            ])
            ->assertOk();

        $pedidoB2 = Pedido::create(['user_id' => $supervisor->id, 'estado' => 'pendiente_pago', 'subtotal' => 25, 'impuesto' => 0, 'descuento' => 0, 'total' => 25]);
        $pedidoB2->detalles()->create(['producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 25, 'subtotal' => 25, 'descuento' => 0]);

        $this->actingAs($supervisor)
            ->postJson(route('caja.procesar-pago', $pedidoB2), [
                'tipo_documento' => 'boleta',
                'metodo_pago' => 'efectivo',
                'monto' => 25,
            ])
            ->assertOk();

        // Correlativos consecutivos independientes del ID del pedido
        $this->assertSame('NV-00000001', Factura::where('pedido_id', $pedidoNV->id)->firstOrFail()->numero_factura);
        $this->assertSame('B001-00000001', Factura::where('pedido_id', $pedidoB1->id)->firstOrFail()->numero_factura);
        $this->assertSame('B001-00000002', Factura::where('pedido_id', $pedidoB2->id)->firstOrFail()->numero_factura);

        // Stock después de vender 1 + 2 + 1 = 4 unidades -> 16
        $this->assertEquals(16.0, (float) $inventario->fresh()->stock_actual);

        // Anular pedidoB1 (2 unidades, S/. 50) con devolución de dinero
        $this->actingAs($supervisor)
            ->post(route('caja.anular-pedido-pagado', $pedidoB1), [
                'motivo' => 'Error de digitación',
                'devolver_dinero' => true,
            ])
            ->assertRedirect(route('caja.historial'));

        // Stock devuelto (16 + 2 = 18) y egreso de S/. 50 registrado en el turno abierto
        $this->assertEquals(18.0, (float) $inventario->fresh()->stock_actual);
        $this->assertSame('cancelado_con_consumo', $pedidoB1->fresh()->estado);

        $devolucion = Gasto::where('turno_caja_id', $turno->id)->first();
        $this->assertNotNull($devolucion);
        $this->assertEquals(50.0, (float) $devolucion->monto);

        // Efectivo esperado en caja: 200 apertura + 100 efectivo cobrado - 50 devuelto = 250
        $this->assertEquals(250.0, $turno->calcularEfectivoEsperado());
    }
}

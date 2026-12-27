<?php

namespace Tests\Feature;

use App\Events\PagoCompletado;
use App\Listeners\DescontarInventarioListener;
use App\Listeners\GenerarFacturaAutomaticaListener;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Comanda;
use App\Models\Compra;
use App\Models\Configuracion;
use App\Models\DetalleCompra;
use App\Models\DetallePedido;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Inventario;
use App\Models\Mesa;
use App\Models\MovimientoInventario;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Models\User;
use Database\Seeders\RolesPermisosSeeder;
use App\Services\Caja\AperturaCajaService;
use App\Services\Caja\CierreCajaService;
use App\Services\Comanda\PedidoEstadoService;
use App\Services\CompraPagoService;
use App\Services\CompraService;
use App\Services\FacturacionService;
use App\Services\GenerarComandasPorAreaService;
use App\Services\InventarioService;
use App\Services\Mesa\MesaAperturaService;
use App\Services\Pago\ProcesarPagoService;
use App\Services\Pedido\CorreccionPedidoService;
use App\Services\Pedido\PedidoEnvioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConcurrenciaEIntegridadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Categoria $categoria;
    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisosSeeder::class);

        $this->user = User::factory()->create([
            'name' => 'Cajero Test',
            'email' => 'cajero@test.local',
            'activo' => true,
        ]);
        $this->user->assignRole('administrador');

        Auth::login($this->user);

        Configuracion::establecer('porcentaje_impuesto', '0', 'number', null, 'impuestos');
        Configuracion::establecer('incluir_impuesto_precio', 'false', 'boolean', null, 'impuestos');
        Configuracion::establecer('cocina_habilitada', 'true', 'boolean', null, 'operacion');
        Configuracion::establecer('barra_habilitada', 'true', 'boolean', null, 'operacion');
        Configuracion::establecer('greenter_habilitado', 'false', 'boolean', null, 'facturacion_electronica');

        $this->categoria = Categoria::create([
            'nombre' => 'Bebidas',
            'tipo' => 'barra',
            'activa' => true,
        ]);

        $this->producto = Producto::create([
            'categoria_id' => $this->categoria->id,
            'nombre' => 'Gaseosa 500ml',
            'precio' => 10.00,
            'activo' => true,
            'disponible' => true,
            'controlar_stock' => true,
            'tipo_control_stock' => 'venta',
            'area_produccion' => 'barra',
        ]);

        Inventario::create([
            'producto_id' => $this->producto->id,
            'stock_actual' => 20,
            'stock_minimo' => 2,
            'unidad_medida' => 'unidad',
        ]);
    }

    public function test_no_permite_abrir_ni_cerrar_caja_dos_veces(): void
    {
        $apertura = app(AperturaCajaService::class);
        $cierre = app(CierreCajaService::class);

        $turno = $apertura->abrir(['monto_apertura' => 100]);
        $this->assertSame('abierta', $turno->estado);

        $this->expectException(\RuntimeException::class);
        try {
            $apertura->abrir(['monto_apertura' => 100]);
        } finally {
            $this->assertSame(1, TurnoCaja::where('cajero_id', $this->user->id)->where('estado', 'abierta')->count());
        }
    }

    public function test_no_permite_cerrar_caja_dos_veces_ni_cobrar_en_caja_cerrada(): void
    {
        $turno = app(AperturaCajaService::class)->abrir(['monto_apertura' => 50]);
        $cierre = app(CierreCajaService::class);

        $cierre->cerrar($turno, 50, 'Primer cierre');
        $this->assertSame('cerrada', $turno->fresh()->estado);

        $falloSegundoCierre = false;
        try {
            $cierre->cerrar($turno, 50, 'Segundo cierre');
        } catch (\RuntimeException) {
            $falloSegundoCierre = true;
        }
        $this->assertTrue($falloSegundoCierre);

        $pedido = $this->crearPedidoConItem(2);
        $falloPagoEnCajaCerrada = false;
        try {
            app(ProcesarPagoService::class)->procesar($pedido, [
                'metodo_pago' => 'efectivo',
                'monto' => 20,
                'tipo_documento' => 'boleta',
            ], $turno);
        } catch (\InvalidArgumentException) {
            $falloPagoEnCajaCerrada = true;
        }
        $this->assertTrue($falloPagoEnCajaCerrada);
        $this->assertSame(0, Pago::where('pedido_id', $pedido->id)->count());
    }

    public function test_cobro_duplicado_es_rechazado_y_listeners_son_idempotentes(): void
    {
        $turno = app(AperturaCajaService::class)->abrir(['monto_apertura' => 100]);
        $mesa = Mesa::create(['numero' => 'M1', 'capacidad' => 4, 'estado' => 'ocupada']);
        $pedido = $this->crearPedidoConItem(3, $mesa);

        $service = app(ProcesarPagoService::class);
        $resultado = $service->procesar($pedido, [
            'metodo_pago' => 'efectivo',
            'monto' => 30,
            'tipo_documento' => 'boleta',
        ], $turno);

        $this->assertSame('pagado', $resultado['pedido']->estado);
        $this->assertSame(17, (int) Inventario::where('producto_id', $this->producto->id)->value('stock_actual'));
        $this->assertSame(1, Factura::where('pedido_id', $pedido->id)->count());
        $this->assertSame('libre', $mesa->fresh()->estado);

        // Un segundo intento de cobro sobre el mismo pedido debe fallar.
        $rechazado = false;
        try {
            $service->procesar($pedido, [
                'metodo_pago' => 'efectivo',
                'monto' => 30,
                'tipo_documento' => 'boleta',
            ], $turno);
        } catch (\InvalidArgumentException) {
            $rechazado = true;
        }
        $this->assertTrue($rechazado);
        $this->assertSame(1, Pago::where('pedido_id', $pedido->id)->count());

        // Re-ejecutar manualmente los listeners de PagoCompletado no debe descontar stock ni facturar dos veces.
        $evento = new PagoCompletado($pedido->fresh(), []);
        app(DescontarInventarioListener::class)->handle($evento);
        app(GenerarFacturaAutomaticaListener::class)->handle($evento);

        $this->assertSame(17, (int) Inventario::where('producto_id', $this->producto->id)->value('stock_actual'));
        $this->assertSame(1, MovimientoInventario::where('pedido_id', $pedido->id)->where('motivo', 'venta')->count());
        $this->assertSame(1, Factura::where('pedido_id', $pedido->id)->count());
    }

    public function test_correlativos_de_comprobantes_son_consecutivos_y_respetan_historial_previo(): void
    {
        $pedidoBase = $this->crearPedidoConItem(1);
        Factura::create([
            'pedido_id' => $pedidoBase->id,
            'numero_factura' => 'F001-00000042',
            'cliente_nombre' => 'Previo',
            'cliente_nit' => '20123456789',
            'subtotal' => 10,
            'impuesto' => 0,
            'propina' => 0,
            'descuento' => 0,
            'total' => 10,
            'estado' => 'emitida',
            'fecha_emision' => now(),
        ]);

        $facturacion = app(FacturacionService::class);
        $this->assertSame('F001-00000043', $facturacion->generarNumeroComprobante('F001'));
        $this->assertSame('F001-00000044', $facturacion->generarNumeroComprobante('F001'));
        $this->assertSame('B001-00000001', $facturacion->generarNumeroComprobante('B001'));
        $this->assertSame('B001-00000002', $facturacion->generarNumeroComprobante('B001'));
        $this->assertSame('NV-00000001', $facturacion->generarNumeroComprobante('NV'));
    }

    public function test_envio_a_cocina_no_duplica_comandas_y_respeta_secuencia(): void
    {
        app(AperturaCajaService::class)->abrir(['monto_apertura' => 50]);
        $pedido1 = $this->crearPedidoConItem(1);
        $pedido2 = $this->crearPedidoConItem(2);

        $envio = app(PedidoEnvioService::class);
        $r1 = $envio->enviar($pedido1);
        $this->assertCount(1, $r1['comandas_creadas']);
        $this->assertSame(1, $r1['comandas_creadas'][0]['numero']);

        // Reenviar el mismo pedido sin ítems nuevos debe ser rechazado.
        $rechazado = false;
        try {
            $envio->enviar($pedido1);
        } catch (\InvalidArgumentException) {
            $rechazado = true;
        }
        $this->assertTrue($rechazado);
        $this->assertSame(1, Comanda::where('pedido_id', $pedido1->id)->count());

        // El siguiente pedido obtiene el correlativo 2.
        $r2 = $envio->enviar($pedido2);
        $this->assertSame(2, $r2['comandas_creadas'][0]['numero']);
    }

    public function test_cocina_no_sobrescribe_pedido_pagado_ni_mesa_libre(): void
    {
        $mesa = Mesa::create(['numero' => 'M2', 'capacidad' => 4, 'estado' => 'libre']);
        $pedido = $this->crearPedidoConItem(1, $mesa);
        $pedido->update(['estado' => 'pagado']);

        app(PedidoEstadoService::class)->marcarComoLista($pedido);

        $this->assertSame('pagado', $pedido->fresh()->estado);
        $this->assertSame('libre', $mesa->fresh()->estado);
    }

    public function test_mesa_apertura_evita_conflictos_entre_meseros_y_marca_ocupada(): void
    {
        app(AperturaCajaService::class)->abrir(['monto_apertura' => 50]);
        $mesa = Mesa::create(['numero' => 'M3', 'capacidad' => 4, 'estado' => 'libre']);

        $service = app(MesaAperturaService::class);
        $primera = $service->abrir($mesa);
        $this->assertFalse($primera['ya_existe']);
        $this->assertSame('ocupada', $mesa->fresh()->estado);

        // El mismo usuario reutiliza el pedido activo.
        $segunda = $service->abrir($mesa);
        $this->assertTrue($segunda['ya_existe']);
        $this->assertSame($primera['pedido']->id, $segunda['pedido']->id);

        // Otro usuario recibe error.
        $otroMesero = User::factory()->create([
            'name' => 'Otro Mesero',
            'email' => 'mesero2@test.local',
            'activo' => true,
        ]);
        $otroMesero->assignRole('mesero');
        Auth::login($otroMesero);

        $rechazado = false;
        try {
            $service->abrir($mesa);
        } catch (\InvalidArgumentException) {
            $rechazado = true;
        }
        $this->assertTrue($rechazado);
        $this->assertSame(1, Pedido::where('mesa_id', $mesa->id)->activos()->count());
    }

    public function test_correccion_eliminar_y_anular_pedido_son_idempotentes(): void
    {
        app(AperturaCajaService::class)->abrir(['monto_apertura' => 100]);
        $mesa = Mesa::create(['numero' => 'M4', 'capacidad' => 4, 'estado' => 'ocupada']);
        $pedido = $this->crearPedidoConItem(2, $mesa);
        $pedido->update(['estado' => 'pagado']);
        $detalle = $pedido->detalles()->firstOrFail();

        $correccion = app(CorreccionPedidoService::class);

        // Eliminar el mismo detalle dos veces no debe devolver stock ni registrar gasto dos veces.
        $correccion->eliminarProducto($detalle, 'Error de digitación', true);
        $correccion->eliminarProducto($detalle, 'Error de digitación', true);

        $this->assertSame(22, (int) Inventario::where('producto_id', $this->producto->id)->value('stock_actual'));
        $this->assertSame(1, Gasto::count());

        // Anular un pedido dos veces no debe devolver stock ni dinero dos veces.
        $pedido2 = $this->crearPedidoConItem(4, $mesa);
        $pedido2->update(['estado' => 'pagado']);
        $correccion->anular($pedido2, 'Anulación cliente', true);
        $correccion->anular($pedido2, 'Anulación cliente', true);

        $this->assertSame(26, (int) Inventario::where('producto_id', $this->producto->id)->value('stock_actual'));
        $this->assertSame(2, Gasto::count());
        $this->assertSame('cancelado_con_consumo', $pedido2->fresh()->estado);
    }

    public function test_compra_pago_y_eliminacion_son_consistentes(): void
    {
        $compra = Compra::create([
            'usuario_id' => $this->user->id,
            'tipo_documento' => 'factura',
            'fecha_compra' => now()->toDateString(),
            'estado' => 'pendiente',
            'subtotal' => 100,
            'impuesto' => 0,
            'descuento' => 0,
            'total' => 100,
            'monto_pagado' => 0,
            'monto_adeudado' => 100,
        ]);

        DetalleCompra::create([
            'compra_id' => $compra->id,
            'producto_id' => $this->producto->id,
            'cantidad' => 5,
            'precio_unitario' => 20,
            'subtotal' => 100,
        ]);

        $pagoService = app(CompraPagoService::class);
        $pagoService->registrarPago($compra, [
            'monto' => 60,
            'fecha_pago' => now()->toDateString(),
            'metodo_pago' => 'efectivo',
        ]);

        $excedioSaldo = false;
        try {
            $pagoService->registrarPago($compra, [
                'monto' => 50,
                'fecha_pago' => now()->toDateString(),
                'metodo_pago' => 'efectivo',
            ]);
        } catch (\InvalidArgumentException) {
            $excedioSaldo = true;
        }
        $this->assertTrue($excedioSaldo);

        // Doble eliminación de la misma compra no debe descontar stock dos veces.
        $compraService = app(CompraService::class);
        $compraService->eliminarCompra($compra);
        $compraService->eliminarCompra($compra);

        $this->assertSame(15, (int) Inventario::where('producto_id', $this->producto->id)->value('stock_actual'));
    }

    private function crearPedidoConItem(int $cantidad, ?Mesa $mesa = null): Pedido
    {
        $pedido = Pedido::create([
            'mesa_id' => $mesa?->id,
            'user_id' => $this->user->id,
            'estado' => 'lista',
            'subtotal' => 10 * $cantidad,
            'impuesto' => 0,
            'descuento' => 0,
            'total' => 10 * $cantidad,
        ]);

        DetallePedido::create([
            'pedido_id' => $pedido->id,
            'producto_id' => $this->producto->id,
            'cantidad' => $cantidad,
            'precio_unitario' => 10.00,
            'subtotal' => 10.00 * $cantidad,
            'descuento' => 0,
            'estado' => 'listo',
        ]);

        return $pedido->fresh(['detalles', 'mesa']);
    }
}

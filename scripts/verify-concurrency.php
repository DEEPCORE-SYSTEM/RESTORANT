<?php

/**
 * Verificación real de concurrencia multi-proceso (pcntl_fork + MariaDB/MySQL temporal aislado).
 * Nunca toca la base de datos configurada de la aplicación.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\DetallePedido;
use App\Models\Factura;
use App\Models\Inventario;
use App\Models\Mesa;
use App\Models\MovimientoInventario;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Models\User;
use App\Services\Caja\AperturaCajaService;
use App\Services\FacturacionService;
use App\Services\InventarioService;
use App\Services\Mesa\MesaAperturaService;
use App\Services\Pago\ProcesarPagoService;
use App\Services\Pedido\PedidoEnvioService;
use App\Services\SecuenciaService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

if (! function_exists('pcntl_fork') || ! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
    fwrite(STDERR, "Requiere extensión pcntl y conexión MySQL/MariaDB.\n");
    exit(1);
}

$original = config('database.connections.' . config('database.default'));
$dbName = 'restorant_concurrency_' . bin2hex(random_bytes(6));

DB::statement("CREATE DATABASE `{$dbName}`");
config([
    'database.connections.concurrency_check' => array_merge($original, ['database' => $dbName, 'url' => null]),
    'database.default' => 'concurrency_check',
]);
DB::setDefaultConnection('concurrency_check');

/**
 * Ejecuta $workers procesos paralelos sincronizados y retorna los resultados JSON de cada proceso.
 */
function runParallel(int $workers, callable $task): array
{
    DB::disconnect();
    $tmpDir = sys_get_temp_dir() . '/restorant_conc_' . bin2hex(random_bytes(6));
    mkdir($tmpDir, 0700, true);
    $children = [];

    for ($i = 0; $i < $workers; $i++) {
        $pid = pcntl_fork();
        if ($pid === -1) {
            throw new RuntimeException('No se pudo crear proceso hijo');
        }
        if ($pid === 0) {
            try {
                DB::purge('concurrency_check');
                $res = $task($i);
                file_put_contents("{$tmpDir}/{$i}.json", json_encode(['ok' => true, 'data' => $res]));
                exit(0);
            } catch (Throwable $e) {
                file_put_contents("{$tmpDir}/{$i}.json", json_encode(['ok' => false, 'error' => get_class($e) . ': ' . $e->getMessage()]));
                exit(0);
            }
        }
        $children[] = $pid;
    }

    foreach ($children as $pid) {
        pcntl_waitpid($pid, $status);
    }

    DB::purge('concurrency_check');
    $results = [];
    for ($i = 0; $i < $workers; $i++) {
        $file = "{$tmpDir}/{$i}.json";
        $results[$i] = file_exists($file) ? json_decode(file_get_contents($file), true) : ['ok' => false, 'error' => 'missing'];
        @unlink($file);
    }
    @rmdir($tmpDir);

    return $results;
}

try {
    Artisan::call('migrate', ['--force' => true]);

    Configuracion::establecer('porcentaje_impuesto', '0', 'number', null, 'impuestos');
    Configuracion::establecer('incluir_impuesto_precio', 'false', 'boolean', null, 'impuestos');
    Configuracion::establecer('cocina_habilitada', 'true', 'boolean', null, 'operacion');
    Configuracion::establecer('barra_habilitada', 'true', 'boolean', null, 'operacion');
    Configuracion::establecer('greenter_habilitado', 'false', 'boolean', null, 'facturacion_electronica');

    $users = [];
    for ($i = 1; $i <= 4; $i++) {
        $users[] = User::factory()->create([
            'name' => "Usuario {$i}",
            'email' => "user{$i}@conc.test",
            'activo' => true,
        ]);
    }
    $cajeroId = $users[0]->id;

    $categoria = Categoria::create(['nombre' => 'Bebidas', 'tipo' => 'barra', 'activa' => true]);
    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'nombre' => 'Agua 500ml',
        'precio' => 10.00,
        'activo' => true,
        'disponible' => true,
        'controlar_stock' => true,
        'tipo_control_stock' => 'venta',
        'area_produccion' => 'barra',
    ]);
    Inventario::create([
        'producto_id' => $producto->id,
        'stock_actual' => 100,
        'stock_minimo' => 5,
        'unidad_medida' => 'unidad',
    ]);

    // 1. Apertura de caja concurrente (4 procesos, mismo cajero) -> exactamente 1 abierta.
    $resCaja = runParallel(4, function () use ($cajeroId) {
        Auth::loginUsingId($cajeroId);
        $turno = app(AperturaCajaService::class)->abrir(['monto_apertura' => 100]);

        return $turno->id;
    });
    $okCaja = count(array_filter($resCaja, fn ($r) => $r['ok']));
    $abiertas = TurnoCaja::where('cajero_id', $cajeroId)->where('estado', 'abierta')->count();
    if ($okCaja !== 1 || $abiertas !== 1) {
        throw new RuntimeException("Fallo apertura caja concurrente: ok={$okCaja}, abiertas={$abiertas}");
    }
    $turnoId = TurnoCaja::where('cajero_id', $cajeroId)->where('estado', 'abierta')->value('id');
    echo "PASS [1/6]: Apertura caja concurrente (4 procesos -> 1 éxito, 3 rechazos).\n";

    // 2. Apertura de mesa concurrente (4 meseros distintos en la misma mesa) -> exactamente 1 pedido activo.
    $mesa = Mesa::create(['numero' => 'M-CONC', 'capacidad' => 4, 'estado' => 'libre']);
    $userIds = array_map(fn ($u) => $u->id, $users);
    $resMesa = runParallel(4, function (int $i) use ($userIds, $mesa) {
        Auth::loginUsingId($userIds[$i]);
        $r = app(MesaAperturaService::class)->abrir(Mesa::findOrFail($mesa->id));

        return $r['pedido']->id;
    });
    $okMesa = count(array_filter($resMesa, fn ($r) => $r['ok']));
    $pedidosMesa = Pedido::where('mesa_id', $mesa->id)->activos()->count();
    if ($okMesa !== 1 || $pedidosMesa !== 1) {
        throw new RuntimeException("Fallo apertura mesa concurrente: ok={$okMesa}, pedidos={$pedidosMesa}");
    }
    echo "PASS [2/6]: Apertura mesa concurrente (4 meseros -> 1 pedido activo, 3 rechazos).\n";

    // 3. Envío concurrente del mismo pedido a cocina/barra -> exactamente 1 comanda.
    $pedidoEnvio = Pedido::where('mesa_id', $mesa->id)->activos()->firstOrFail();
    DetallePedido::create([
        'pedido_id' => $pedidoEnvio->id,
        'producto_id' => $producto->id,
        'cantidad' => 2,
        'precio_unitario' => 10.00,
        'subtotal' => 20.00,
        'descuento' => 0,
        'estado' => 'pendiente',
    ]);
    $pedidoEnvio->calcularTotal();

    $resEnvio = runParallel(4, function () use ($cajeroId, $pedidoEnvio) {
        Auth::loginUsingId($cajeroId);
        $r = app(PedidoEnvioService::class)->enviar(Pedido::findOrFail($pedidoEnvio->id));

        return count($r['comandas_creadas']);
    });
    $okEnvio = count(array_filter($resEnvio, fn ($r) => $r['ok']));
    $comandas = DB::table('comandas')->where('pedido_id', $pedidoEnvio->id)->count();
    if ($okEnvio !== 1 || $comandas !== 1) {
        throw new RuntimeException("Fallo envío comanda concurrente: ok={$okEnvio}, comandas={$comandas}");
    }
    echo "PASS [3/6]: Envío concurrente de comandas (4 procesos -> 1 comanda, 3 rechazos).\n";

    // 4. Correlativos concurrentes F001 + secuencias de comandas (4 procesos x 15 = 60 únicos).
    $resCorr = runParallel(4, function () {
        $fact = app(FacturacionService::class);
        $sec = app(SecuenciaService::class);
        $facturas = [];
        $comandas = [];
        for ($j = 0; $j < 15; $j++) {
            $facturas[] = $fact->generarNumeroComprobante('F001');
            $comandas[] = $sec->siguiente('comanda', fn () => 0);
        }

        return ['facturas' => $facturas, 'comandas' => $comandas];
    });
    $allFact = [];
    $allCom = [];
    foreach ($resCorr as $r) {
        if (! $r['ok']) {
            throw new RuntimeException('Error generando correlativos: ' . $r['error']);
        }
        $allFact = array_merge($allFact, $r['data']['facturas']);
        $allCom = array_merge($allCom, $r['data']['comandas']);
    }
    if (count(array_unique($allFact)) !== 60 || count(array_unique($allCom)) !== 60) {
        throw new RuntimeException('Correlativos duplicados detectados!');
    }
    echo "PASS [4/6]: Correlativos concurrentes (60 F001 únicos + 60 comandas únicas sin colisión).\n";

    // 5. Cobro concurrente del mismo pedido (4 procesos) -> 1 cobro, 1 descuento stock, 1 factura.
    $pedidoCobro = Pedido::create([
        'mesa_id' => null,
        'user_id' => $cajeroId,
        'estado' => 'lista',
        'subtotal' => 50,
        'impuesto' => 0,
        'descuento' => 0,
        'total' => 50,
    ]);
    DetallePedido::create([
        'pedido_id' => $pedidoCobro->id,
        'producto_id' => $producto->id,
        'cantidad' => 5,
        'precio_unitario' => 10.00,
        'subtotal' => 50.00,
        'descuento' => 0,
        'estado' => 'listo',
    ]);

    $resPago = runParallel(4, function () use ($cajeroId, $pedidoCobro, $turnoId) {
        Auth::loginUsingId($cajeroId);
        $r = app(ProcesarPagoService::class)->procesar(
            Pedido::findOrFail($pedidoCobro->id),
            ['metodo_pago' => 'efectivo', 'monto' => 50, 'tipo_documento' => 'boleta'],
            TurnoCaja::findOrFail($turnoId)
        );

        return $r['pedido']->estado;
    });
    $okPago = count(array_filter($resPago, fn ($r) => $r['ok']));
    $pagosCount = Pago::where('pedido_id', $pedidoCobro->id)->count();
    $facturasCount = Factura::where('pedido_id', $pedidoCobro->id)->count();
    $movsVenta = MovimientoInventario::where('pedido_id', $pedidoCobro->id)->where('motivo', 'venta')->count();
    $stockTrasVenta = (int) Inventario::where('producto_id', $producto->id)->value('stock_actual');
    if ($okPago !== 1 || $pagosCount !== 1 || $facturasCount !== 1 || $movsVenta !== 1 || $stockTrasVenta !== 95) {
        throw new RuntimeException("Fallo cobro concurrente: ok={$okPago}, pagos={$pagosCount}, facturas={$facturasCount}, movs={$movsVenta}, stock={$stockTrasVenta}");
    }
    echo "PASS [5/6]: Cobro concurrente (4 procesos -> 1 pago, 1 factura, 1 descuento stock=95).\n";

    // 6. Salidas concurrentes en InventarioService (4 procesos x 10 unidades = 40 -> stock exacto 55).
    $resInv = runParallel(4, function () use ($cajeroId, $producto) {
        Auth::loginUsingId($cajeroId);
        $inv = app(InventarioService::class);
        for ($j = 0; $j < 10; $j++) {
            $inv->salida($producto->id, 1, 'ajuste_test');
        }

        return 10;
    });
    foreach ($resInv as $r) {
        if (! $r['ok']) {
            throw new RuntimeException('Error en InventarioService concurrente: ' . $r['error']);
        }
    }
    $stockFinal = (int) Inventario::where('producto_id', $producto->id)->value('stock_actual');
    if ($stockFinal !== 55) {
        throw new RuntimeException("Lost update en InventarioService: esperado 55, obtenido {$stockFinal}");
    }
    echo "PASS [6/6]: InventarioService concurrente (40 salidas paralelas -> stock exacto=55, 0 lost updates).\n";
    echo "ALL 6 MULTI-PROCESS CONCURRENCY CHECKS PASSED!\n";
} finally {
    DB::disconnect('concurrency_check');
    config(['database.connections.concurrency_admin' => $original]);
    DB::connection('concurrency_admin')->statement("DROP DATABASE IF EXISTS `{$dbName}`");
}

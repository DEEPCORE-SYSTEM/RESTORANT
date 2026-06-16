<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CategoriasController;
use App\Http\Controllers\CocinaController;
use App\Http\Controllers\BarraController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\ProveedoresController;
use App\Http\Controllers\ComprasController;
use App\Http\Controllers\MesasController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuAdminController;
use App\Http\Controllers\PedidosController;
use App\Http\Controllers\ProductosController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;




Route::get('/', [AuthController::class, 'index']);

// Ruta para cambiar idioma (sin autenticación para que funcione en login)
Route::get('/locale/{locale}', [LocaleController::class, 'changeLocale'])->name('locale.change');


Route::prefix('menu')->name('menu.')->controller(MenuController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/mesa/{mesa}', 'mesa')->name('mesa');
    Route::get('/categoria/{categoria}', 'categoria')->name('categoria');
    Route::get('/plato/{plato}', 'plato')->name('plato');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth'])->group(function () {
    // Perfil del usuario (sin permisos especiales, todos pueden ver/editar su perfil)
    Route::prefix('perfil')->name('perfil.')->controller(PerfilController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('/edit', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
    });

    Route::prefix('dashboard')->name('dashboard.')->middleware('can:ver dashboard')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::get('/load-dashboard-data', [DashboardController::class, 'loadDashboardData'])->name('load-data');
    });

    Route::prefix('mesas')->name('mesas.')->controller(MesasController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{mesa}/estado', 'obtenerEstado')->name('estado');
        Route::get('/{mesa}/edit', 'edit')->name('edit');
        Route::put('/{mesa}', 'update')->name('update');
        Route::delete('/{mesa}', 'destroy')->name('destroy');
        Route::post('/{mesa}/abrir', 'abrir')->name('abrir');
        Route::post('/{mesa}/liberar', 'liberar')->name('liberar');
        Route::post('/{mesa}/transferir', 'transferir')->name('transferir');
    });

    Route::prefix('pedidos')->name('pedidos.')->controller(PedidosController::class)->group(function () {
        Route::get('/{pedido}/estado', 'obtenerEstado')->name('estado');
        Route::get('/{pedido}/edit', 'edit')->name('edit');
        Route::get('/detalle/{detalle}', 'obtenerDetalle')->name('obtener-detalle');
        Route::post('/{pedido}/agregar-producto', 'agregarProducto')->name('agregar-producto');
        Route::post('/detalle/{detalle}/cantidad', 'actualizarCantidad')->name('actualizar-cantidad');
        Route::post('/detalle/{detalle}/actualizar', 'actualizarDetalle')->name('actualizar-detalle');
        Route::post('/detalle/{detalle}/observaciones', 'actualizarObservaciones')->name('actualizar-observaciones');
        Route::post('/detalle/{detalle}/descuento', 'aplicarDescuentoLinea')->name('aplicar-descuento-linea')->middleware('can:aplicar descuentos');
        Route::post('/detalle/{detalle}/eliminar', 'eliminarProducto')->name('eliminar-producto');
        Route::post('/{pedido}/enviar-cocina', 'enviarACocina')->name('enviar-cocina');
        Route::post('/{pedido}/solicitar-cuenta', 'solicitarCuenta')->name('solicitar-cuenta');
        Route::post('/{pedido}/anular', 'anular')->name('anular')->middleware('can:anular pedidos');
        Route::post('/{pedido}/cancelar', 'cancelarPedido')->name('cancelar');
        Route::get('/{pedido}/detalles-productos', 'obtenerDetallesProductos')->name('detalles-productos');
        Route::delete('/{pedido}/borrador', 'eliminarBorrador')->name('eliminar-borrador');
    });

    Route::prefix('cocina')->name('cocina.')->middleware('can:ver cocina')->controller(CocinaController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/comanda/{comanda}', 'show')->name('show');
        Route::post('/detalle/{detalle}/preparando', 'marcarPreparando')->name('marcar-preparando')->middleware('can:marcar preparando');
        Route::post('/detalle/{detalle}/listo', 'marcarListo')->name('marcar-listo')->middleware('can:marcar listo');
    });

    Route::prefix('barra')->name('barra.')->middleware('can:ver barra')->controller(BarraController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/comanda/{comanda}', 'show')->name('show');
        Route::post('/detalle/{detalle}/preparando', 'marcarPreparando')->name('marcar-preparando')->middleware('can:marcar preparando barra');
        Route::post('/detalle/{detalle}/listo', 'marcarListo')->name('marcar-listo')->middleware('can:marcar listo barra');
    });

    Route::prefix('caja')->name('caja.')->middleware('can:ver caja')->controller(CajaController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/abrir', 'abrirVista')->name('abrir-vista')->middleware('can:abrir caja');
        Route::post('/abrir', 'abrir')->name('abrir')->middleware('can:abrir caja');
        Route::get('/resumen-cerrar', 'resumenCerrar')->name('resumen-cerrar')->middleware('can:cerrar caja');
        Route::post('/cerrar', 'cerrar')->name('cerrar')->middleware('can:cerrar caja');
        Route::get('/historial', 'historial')->name('historial')->middleware('can:ver historial caja');
        Route::get('/historial/{turnoCaja}', 'showTurno')->name('show-turno')->middleware('can:ver historial caja');
        Route::delete('/historial/{turnoCaja}', 'destroyTurno')->name('destroy-turno')->middleware('can:ver historial caja');
        Route::get('/venta-para-llevar', 'ventaParaLlevar')->name('venta-para-llevar')->middleware('can:venta para llevar');
        Route::post('/venta-para-llevar/crear-pedido', 'crearPedidoParaLlevar')->name('crear-pedido-para-llevar')->middleware('can:venta para llevar');
        Route::get('/pedido/{pedido}/ver', 'verPedido')->name('ver-pedido');
        Route::get('/pedido/{pedido}/editar-pagado', 'editarPedidoPagado')->name('editar-pedido-pagado')->middleware('can:corregir pedidos pagados');
        Route::post('/pedido/{pedido}/agregar-producto-pagado', 'agregarProductoAPedidoPagado')->name('agregar-producto-pedido-pagado')->middleware('can:corregir pedidos pagados');
        Route::post('/detalle-pedido/{detalle}/eliminar-producto-pagado', 'eliminarProductoDePedidoPagado')->name('eliminar-producto-pedido-pagado')->middleware('can:corregir pedidos pagados');
        Route::post('/pedido/{pedido}/anular-pagado', 'anularPedidoPagado')->name('anular-pedido-pagado')->middleware('can:anular pedidos');
        Route::get('/pedido/{pedido}/pago', 'mostrarPago')->name('pago')->middleware('can:procesar pagos');
        Route::post('/pedido/{pedido}/pagar', 'procesarPago')->name('procesar-pago')->middleware('can:procesar pagos');
        Route::get('/pedido/{pedido}/ticket', 'ticket')->name('ticket');
        Route::post('/pedido/{pedido}/descuento', 'aplicarDescuento')->name('aplicar-descuento')->middleware('can:aplicar descuentos');
        Route::post('/pedido/{pedido}/calcular-division-items', 'calcularDivisionItems')->name('calcular-division-items')->middleware('can:dividir cuenta');
        Route::post('/pedido/{pedido}/calcular-cuenta-separada', 'calcularCuentaSeparada')->name('calcular-cuenta-separada')->middleware('can:dividir cuenta');
        Route::post('/pedido/{pedido}/validar-division-items', 'validarDivisionItems')->name('validar-division-items')->middleware('can:dividir cuenta');
        Route::post('/pedido/{pedido}/calcular-totales-pagos', 'calcularTotalesPagos')->name('calcular-totales-pagos')->middleware('can:procesar pagos');
        Route::post('/calcular-cambio', 'calcularCambio')->name('calcular-cambio')->middleware('can:procesar pagos');
        Route::post('/pedido/{pedido}/dividir-items', 'dividirCuentaPorItems')->name('dividir-items')->middleware('can:dividir cuenta');
        Route::post('/pedido/{pedido}/procesar-cuenta-separada', 'procesarCuentaSeparada')->name('procesar-cuenta-separada')->middleware('can:dividir cuenta');
    });


    Route::prefix('gastos')->name('gastos.')->middleware('can:ver caja')->controller(\App\Http\Controllers\GastosController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/listar', 'listar')->name('listar');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{gasto}', 'show')->name('show');
        Route::get('/{gasto}/edit', 'edit')->name('edit');
        Route::put('/{gasto}', 'update')->name('update');
        Route::delete('/{gasto}', 'destroy')->name('destroy');
    });


    Route::prefix('facturas')->name('facturas.')->controller(\App\Http\Controllers\FacturaController::class)->group(function () {
        Route::get('/pedido/{pedido}/boleta', 'boleta')->name('boleta');
        Route::get('/pedido/{pedido}/factura', 'factura')->name('factura');
        Route::get('/pedido/{pedido}/nota-venta', 'notaVenta')->name('nota-venta');
        Route::post('/pedido/{pedido}/emitir-boleta-electronica', 'emitirBoletaElectronica')->name('emitir-boleta-electronica');
        Route::get('/probar-electronica', 'probarElectronica')->name('probar-electronica')->middleware('can:ver configuracion');
        Route::post('/{factura}/probar-electronica', 'procesarPruebaElectronica')->name('procesar-prueba-electronica')->middleware('can:ver configuracion');
    });

    Route::prefix('reportes')->name('reportes.')->middleware('can:ver reportes')->controller(ReportesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/ventas', 'ventas')->name('ventas');
        Route::get('/productos', 'productos')->name('productos');
    });

    Route::prefix('productos')->name('productos.')->middleware('can:ver productos')->controller(ProductosController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{producto}', 'show')->name('show');
        Route::get('/{producto}/edit', 'edit')->name('edit');
        Route::put('/{producto}', 'update')->name('update');
        Route::delete('/{producto}', 'destroy')->name('destroy');
    });

    Route::prefix('categorias')->name('categorias.')->middleware('can:ver categorias')->controller(CategoriasController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{categoria}/edit', 'edit')->name('edit');
        Route::put('/{categoria}', 'update')->name('update');
        Route::delete('/{categoria}', 'destroy')->name('destroy');
    });

    Route::prefix('usuarios')->name('usuarios.')->middleware('can:ver usuarios')->controller(UsuariosController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create')->middleware('can:crear usuarios');
        Route::post('/', 'store')->name('store')->middleware('can:crear usuarios');
        Route::get('/{usuario}/edit', 'edit')->name('edit')->middleware('can:editar usuarios');
        Route::put('/{usuario}', 'update')->name('update')->middleware('can:editar usuarios');
        Route::delete('/{usuario}', 'destroy')->name('destroy')->middleware('can:eliminar usuarios');

        Route::prefix('roles')->name('roles.')->middleware('can:ver usuarios')->controller(RolesController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create')->middleware('can:crear usuarios');
            Route::post('/', 'store')->name('store')->middleware('can:crear usuarios');
            Route::get('/{role}/edit', 'edit')->name('edit')->middleware('can:editar usuarios');
            Route::put('/{role}', 'update')->name('update')->middleware('can:editar usuarios');
            Route::delete('/{role}', 'destroy')->name('destroy')->middleware('can:eliminar usuarios');
        });
    });

    Route::prefix('configuracion')->name('configuracion.')->middleware('can:ver configuracion')->controller(ConfiguracionController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
    });

    Route::prefix('inventario')->name('inventario.')->middleware('can:ver inventario')->controller(InventarioController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create')->middleware('can:editar inventario');
        Route::post('/', 'store')->name('store')->middleware('can:editar inventario');
        Route::get('/{inventario}/edit', 'edit')->name('edit')->middleware('can:editar inventario');
        Route::put('/{inventario}', 'update')->name('update')->middleware('can:editar inventario');
        Route::delete('/{inventario}', 'destroy')->name('destroy')->middleware('can:eliminar inventario');
    });

    Route::prefix('clientes')->name('clientes.')->controller(ClientesController::class)->group(function () {
        Route::get('/buscar', 'buscar')->name('buscar');
        // Ruta de consulta sin restricción de permisos (se usa en el formulario de creación)
        Route::post('/consultar-documento', 'consultarDocumento')->name('consultar-documento');
    });

    Route::prefix('clientes')->name('clientes.')->middleware('can:ver clientes')->controller(ClientesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create')->middleware('can:crear clientes');
        Route::post('/', 'store')->name('store')->middleware('can:crear clientes');
        Route::get('/{cliente}/edit', 'edit')->name('edit')->middleware('can:editar clientes');
        Route::put('/{cliente}', 'update')->name('update')->middleware('can:editar clientes');
        Route::delete('/{cliente}', 'destroy')->name('destroy')->middleware('can:eliminar clientes');
        Route::get('/{cliente}', 'show')->name('show');
    });

    Route::prefix('proveedores')->name('proveedores.')->middleware('can:ver proveedores')->controller(ProveedoresController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create')->middleware('can:crear proveedores');
        Route::post('/', 'store')->name('store')->middleware('can:crear proveedores');
        Route::get('/{proveedor}', 'show')->name('show');
        Route::get('/{proveedor}/edit', 'edit')->name('edit')->middleware('can:editar proveedores');
        Route::put('/{proveedor}', 'update')->name('update')->middleware('can:editar proveedores');
        Route::delete('/{proveedor}', 'destroy')->name('destroy')->middleware('can:eliminar proveedores');
    });

    Route::prefix('compras')->name('compras.')->middleware('can:ver compras')->controller(ComprasController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create')->middleware('can:crear compras');
        Route::post('/calcular-detalle', 'calcularDetalle')->name('calcular-detalle')->middleware('can:crear compras');
        Route::post('/calcular-totales', 'calcularTotales')->name('calcular-totales')->middleware('can:crear compras');
        Route::post('/', 'store')->name('store')->middleware('can:crear compras');
        Route::get('/{compra}', 'show')->name('show');
        Route::get('/{compra}/edit', 'edit')->name('edit')->middleware('can:editar compras');
        Route::put('/{compra}', 'update')->name('update')->middleware('can:editar compras');
        Route::delete('/{compra}', 'destroy')->name('destroy')->middleware('can:eliminar compras');
        Route::post('/{compra}/pago', 'agregarPago')->name('agregar-pago')->middleware('can:pagar compras');
    });


    Route::prefix('menu-admin')->name('menu-admin.')->middleware('can:ver productos')->controller(MenuAdminController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/qr/general', 'descargarGeneral')->name('qr-general');
        Route::get('/qr/mesa/{mesa}', 'descargarMesa')->name('qr-mesa');
    });
});

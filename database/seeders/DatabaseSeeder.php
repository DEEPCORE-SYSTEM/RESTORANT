<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use App\Models\Mesa;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        
        $this->call(RolesPermisosSeeder::class);

        
        $adminRole = \Spatie\Permission\Models\Role::where('name', 'administrador')->first();
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@restaurante.com'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('password'),
                'activo' => true,
            ]
        );
        $adminUser->assignRole($adminRole);

        
        for ($i = 1; $i <= 20; $i++) {
            $numero = 'M' . str_pad($i, 2, '0', STR_PAD_LEFT);
            Mesa::updateOrCreate(
                ['numero' => $numero],
                [
                    'capacidad' => rand(2, 8),
                    'estado' => 'libre',
                    'ubicacion' => $i <= 10 ? 'Sala Principal' : 'Terraza',
                    'activa' => true,
                ]
            );
        }

        
        
        Configuracion::establecer('porcentaje_impuesto', '19', 'number', 'Porcentaje de IVA (%)', 'impuestos');
        Configuracion::establecer('incluir_impuesto_precio', 'false', 'boolean', 'Incluir impuesto en el precio mostrado', 'impuestos');
        Configuracion::establecer('nombre_impuesto', 'IGV', 'text', 'Nombre del impuesto', 'impuestos');
        
        
        
        
        Configuracion::establecer('descuento_maximo', '50', 'number', 'Descuento máximo permitido (%)', 'descuentos');
        Configuracion::establecer('requiere_autorizacion_descuento', 'true', 'boolean', 'Requiere autorización para descuentos', 'descuentos');
        Configuracion::establecer('limite_autorizacion_descuento', '20', 'number', 'Límite de descuento sin autorización (%)', 'descuentos');
        
        
        Configuracion::establecer('nombre_empresa', 'Moca Moza', 'text', 'Nombre de la empresa', 'empresa');
        Configuracion::establecer('ruc', '', 'text', 'RUC', 'empresa');
        Configuracion::establecer('direccion', '', 'text', 'Dirección', 'empresa');
        Configuracion::establecer('telefono', '', 'text', 'Teléfono', 'empresa');
        Configuracion::establecer('email', '', 'text', 'Email de contacto', 'empresa');
        Configuracion::establecer('logo', '', 'text', 'URL del logo', 'empresa');
        
        
        Configuracion::establecer('simbolo_moneda', 'S/', 'text', 'Símbolo de moneda', 'moneda');
        Configuracion::establecer('nombre_moneda', 'Soles', 'text', 'Nombre de la moneda', 'moneda');
        Configuracion::establecer('formato_moneda', 'prefix', 'select', 'Formato de moneda', 'moneda');
        
        
        Configuracion::establecer('tiempo_inactividad_cancelacion', '10', 'number', 'Minutos de inactividad para cancelar pedido sin consumo', 'sistema');
        Configuracion::establecer('tiempo_refresh_cocina', '5', 'number', 'Tiempo de actualización automática en cocina (segundos)', 'sistema');
        Configuracion::establecer('tiempo_refresh_barra', '5', 'number', 'Tiempo de actualización automática en barra (segundos)', 'sistema');
        Configuracion::establecer('timeout_sesion', '120', 'number', 'Timeout de sesión (minutos)', 'sistema');
        Configuracion::establecer('formato_fecha', 'd/m/Y', 'select', 'Formato de fecha', 'sistema');
        Configuracion::establecer('formato_hora', 'H:i', 'select', 'Formato de hora', 'sistema');
        
        
        Configuracion::establecer('alerta_stock_bajo', '10', 'number', 'Cantidad mínima para alerta de stock bajo', 'inventario');
        Configuracion::establecer('control_stock_obligatorio', 'true', 'boolean', 'Control de stock obligatorio', 'inventario');
        Configuracion::establecer('permitir_venta_sin_stock', 'false', 'boolean', 'Permitir venta sin stock', 'inventario');
        
        
        Configuracion::establecer('impresora_ticket', '', 'text', 'Nombre de la impresora de tickets', 'impresion');
        Configuracion::establecer('tamaño_ticket', '80mm', 'select', 'Tamaño del ticket', 'impresion');
        Configuracion::establecer('mostrar_logo_ticket', 'true', 'boolean', 'Mostrar logo en tickets', 'impresion');
        Configuracion::establecer('mostrar_codigo_qr', 'false', 'boolean', 'Mostrar código QR en tickets', 'impresion');
        
        
        Configuracion::establecer('notificar_nuevo_pedido', 'true', 'boolean', 'Notificar nuevos pedidos', 'notificaciones');
        Configuracion::establecer('notificar_pedido_listo', 'true', 'boolean', 'Notificar cuando pedido está listo', 'notificaciones');
        Configuracion::establecer('sonido_notificacion', 'true', 'boolean', 'Reproducir sonido en notificaciones', 'notificaciones');
        
        
        Configuracion::establecer('cocina_habilitada', 'true', 'boolean', 'Habilitar módulo de cocina', 'operacion');
        Configuracion::establecer('barra_habilitada', 'true', 'boolean', 'Habilitar módulo de barra', 'operacion');

        
        Configuracion::establecer('greenter_habilitado', 'false', 'boolean', 'Habilitar facturación electrónica con Greenter', 'facturacion_electronica');
        Configuracion::establecer('greenter_modo_pruebas', 'true', 'boolean', 'Modo de pruebas de Greenter (BETA)', 'facturacion_electronica');
        // En modo pruebas, si no se configura, se usa el certificado de prueba por defecto
        $certificadoPrueba = storage_path('app/certificados/certificate.pem');
        $rutaCertificado = file_exists($certificadoPrueba) ? $certificadoPrueba : '';
        Configuracion::establecer('greenter_ruta_certificado', $rutaCertificado, 'text', 'Ruta al certificado digital (.pem, .p12 o .pfx). En modo pruebas, deja vacío para usar el certificado de prueba por defecto', 'facturacion_electronica');
        Configuracion::establecer('greenter_certificado_password', '', 'text', 'Contraseña del certificado PKCS#12 (si aplica)', 'facturacion_electronica');
        Configuracion::establecer('greenter_ruc', '', 'text', 'RUC de la empresa', 'facturacion_electronica');
        Configuracion::establecer('greenter_usuario_sol', '', 'text', 'Usuario Clave SOL', 'facturacion_electronica');
        Configuracion::establecer('greenter_clave_sol', '', 'text', 'Contraseña Clave SOL', 'facturacion_electronica');
        Configuracion::establecer('greenter_ubigeo', '150101', 'text', 'Código de ubigeo', 'facturacion_electronica');
        Configuracion::establecer('greenter_departamento', 'LIMA', 'text', 'Departamento', 'facturacion_electronica');
        Configuracion::establecer('greenter_provincia', 'LIMA', 'text', 'Provincia', 'facturacion_electronica');
        Configuracion::establecer('greenter_distrito', 'LIMA', 'text', 'Distrito', 'facturacion_electronica');
        Configuracion::establecer('greenter_urbanizacion', '-', 'text', 'Urbanización', 'facturacion_electronica');
        Configuracion::establecer('greenter_codigo_local', '0000', 'text', 'Código de establecimiento asignado por SUNAT', 'facturacion_electronica');
        Configuracion::establecer('greenter_nombre_comercial', '', 'text', 'Nombre comercial de la empresa', 'facturacion_electronica');

        
        $this->call(CategoriasProductosSeeder::class);
    }
}

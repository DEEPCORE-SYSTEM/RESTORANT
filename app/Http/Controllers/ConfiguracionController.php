<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ConfiguracionController extends Controller
{
    private const CLAVES_PERMITIDAS = [
        'nombre_empresa', 'ruc', 'direccion', 'telefono', 'email', 'logo',
        'porcentaje_impuesto', 'nombre_impuesto', 'incluir_impuesto_precio',
        'descuento_maximo', 'requiere_autorizacion_descuento', 'limite_autorizacion_descuento',
        'simbolo_moneda', 'nombre_moneda', 'formato_moneda',
        'formato_fecha', 'formato_hora', 'tiempo_inactividad_cancelacion',
        'timeout_sesion', 'tiempo_refresh_cocina', 'tiempo_refresh_barra',
        'alerta_stock_bajo', 'control_stock_obligatorio', 'permitir_venta_sin_stock',
        'impresora_ticket', 'tamaño_ticket', 'mostrar_logo_ticket', 'mostrar_codigo_qr',
        'notificar_nuevo_pedido', 'notificar_pedido_listo', 'sonido_notificacion',
        'cocina_habilitada', 'barra_habilitada',
        'greenter_habilitado', 'greenter_modo_pruebas', 'greenter_ruta_certificado',
        'greenter_certificado_password', 'greenter_ruc', 'greenter_usuario_sol',
        'greenter_clave_sol', 'greenter_nombre_comercial', 'greenter_codigo_local',
        'greenter_ubigeo', 'greenter_departamento', 'greenter_provincia',
        'greenter_distrito', 'greenter_urbanizacion',
    ];

    public function index()
    {
        return view('configuracion.index');
    }

    public function update(Request $request)
    {
        $request->validate([
            'configuraciones' => 'required|array',
            'logo_archivo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'certificado_archivo' => 'nullable|file|mimes:pem,p12,pfx|max:5120',
        ]);

        if ($request->hasFile('logo_archivo')) {
            $logo = $request->file('logo_archivo');
            $extension = $logo->extension() ?: 'png';
            $nombreLogo = Str::uuid() . '_logo.' . $extension;
            $ruta = $logo->storeAs('configuracion', $nombreLogo, 'public');

            $configLogo = Configuracion::where('clave', 'logo')->first();
            if ($configLogo && $configLogo->valor && str_starts_with($configLogo->valor, 'storage/')) {
                $rutaAnterior = str_replace('storage/', '', $configLogo->valor);
                if (Storage::disk('public')->exists($rutaAnterior)) {
                    Storage::disk('public')->delete($rutaAnterior);
                }
            }
            Configuracion::establecer('logo', 'storage/' . $ruta, 'text', 'URL del logo', 'empresa');
        }

        if ($request->hasFile('certificado_archivo')) {
            $certificado = $request->file('certificado_archivo');
            $extension = strtolower($certificado->getClientOriginalExtension());
            if (!in_array($extension, ['pem', 'p12', 'pfx'], true)) {
                return back()->withErrors(['certificado_archivo' => 'Formato de certificado no soportado.']);
            }
            $nombreCertificado = 'certificado_' . Str::uuid() . '.' . $extension;

            $ruta = $certificado->storeAs('certificados', $nombreCertificado);
            $rutaCompleta = storage_path('app/' . $ruta);

            $configCertificado = Configuracion::where('clave', 'greenter_ruta_certificado')->first();
            if ($configCertificado && $configCertificado->valor && file_exists($configCertificado->valor)) {
                $dirCertificados = realpath(storage_path('app/certificados'));
                $rutaAnteriorReal = realpath($configCertificado->valor);
                if ($dirCertificados && $rutaAnteriorReal && str_starts_with($rutaAnteriorReal, $dirCertificados . DIRECTORY_SEPARATOR)) {
                    @unlink($rutaAnteriorReal);
                }
            }

            Configuracion::establecer('greenter_ruta_certificado', $rutaCompleta, 'text', 'Ruta al certificado digital', 'facturacion_electronica');
        }

        $dirCertificadosPermitido = realpath(storage_path('app/certificados'));

        foreach ($request->configuraciones as $clave => $valor) {
            if (!in_array($clave, self::CLAVES_PERMITIDAS, true)) {
                continue;
            }

            if ($clave === 'logo' && $request->hasFile('logo_archivo')) {
                continue;
            }

            if ($clave === 'greenter_ruta_certificado') {
                if ($request->hasFile('certificado_archivo')) {
                    continue;
                }
                if (empty($valor)) {
                    continue;
                }
                $rutaReal = realpath((string) $valor);
                $ext = strtolower(pathinfo((string) $valor, PATHINFO_EXTENSION));
                if (
                    !$dirCertificadosPermitido
                    || !$rutaReal
                    || !str_starts_with($rutaReal, $dirCertificadosPermitido . DIRECTORY_SEPARATOR)
                    || !in_array($ext, ['pem', 'p12', 'pfx'], true)
                ) {
                    return back()->withErrors([
                        'configuraciones.greenter_ruta_certificado' => 'La ruta del certificado debe estar dentro de storage/app/certificados y tener extensión .pem, .p12 o .pfx.',
                    ]);
                }
                $valor = $rutaReal;
            }

            // No sobreescribir secretos existentes cuando el campo de contraseña se envía vacío
            if (Configuracion::esClaveSensible($clave) && ($valor === null || $valor === '')) {
                continue;
            }

            $tipo = 'text';
            if (is_numeric($valor) && (strpos((string) $valor, '.') !== false || is_float($valor))) {
                $tipo = 'number';
            } elseif (in_array($clave, [
                'incluir_impuesto_precio', 'requiere_autorizacion_descuento', 'control_stock_obligatorio',
                'permitir_venta_sin_stock', 'mostrar_logo_ticket', 'mostrar_codigo_qr',
                'notificar_nuevo_pedido', 'notificar_pedido_listo', 'sonido_notificacion',
                'cocina_habilitada', 'barra_habilitada', 'greenter_habilitado', 'greenter_modo_pruebas',
            ], true)) {
                $tipo = 'boolean';
                $valor = ($valor === 'true' || $valor === true || $valor === '1' || $valor === 1) ? 'true' : 'false';
            } elseif (in_array($clave, [
                'formato_moneda', 'formato_fecha', 'formato_hora', 'tamaño_ticket',
            ], true)) {
                $tipo = 'select';
            }

            $categoria = 'general';
            if (str_starts_with($clave, 'greenter_')) {
                $categoria = 'facturacion_electronica';
            } elseif (in_array($clave, ['nombre_empresa', 'ruc', 'direccion', 'telefono', 'email', 'logo'], true)) {
                $categoria = 'empresa';
            } elseif (in_array($clave, ['porcentaje_impuesto', 'nombre_impuesto', 'incluir_impuesto_precio'], true)) {
                $categoria = 'impuestos';
            } elseif (in_array($clave, ['descuento_maximo', 'requiere_autorizacion_descuento', 'limite_autorizacion_descuento'], true)) {
                $categoria = 'descuentos';
            } elseif (in_array($clave, ['simbolo_moneda', 'nombre_moneda', 'formato_moneda'], true)) {
                $categoria = 'moneda';
            } elseif (in_array($clave, ['formato_fecha', 'formato_hora', 'tiempo_inactividad_cancelacion', 'timeout_sesion', 'tiempo_refresh_cocina', 'tiempo_refresh_barra'], true)) {
                $categoria = 'sistema';
            } elseif (in_array($clave, ['alerta_stock_bajo', 'control_stock_obligatorio', 'permitir_venta_sin_stock'], true)) {
                $categoria = 'inventario';
            } elseif (in_array($clave, ['impresora_ticket', 'tamaño_ticket', 'mostrar_logo_ticket', 'mostrar_codigo_qr'], true)) {
                $categoria = 'impresion';
            } elseif (in_array($clave, ['notificar_nuevo_pedido', 'notificar_pedido_listo', 'sonido_notificacion'], true)) {
                $categoria = 'notificaciones';
            } elseif (in_array($clave, ['cocina_habilitada', 'barra_habilitada'], true)) {
                $categoria = 'operacion';
            }

            Configuracion::establecer($clave, $valor, $tipo, null, $categoria);
        }

        AuditoriaService::registrar(
            'actualizar_configuracion',
            'configuraciones',
            null,
            'Configuración actualizada'
        );

        return redirect()->route('configuracion.index')->with('success', __('common.configuration_updated'));
    }
}

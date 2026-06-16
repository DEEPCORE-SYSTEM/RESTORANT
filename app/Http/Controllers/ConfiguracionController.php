<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ConfiguracionController extends Controller
{
    public function index()
    {
        // La vista ahora tiene los campos hardcodeados, solo necesitamos pasar la vista
        return view('configuracion.index');
    }


    public function update(Request $request)
    {
        $request->validate([
            'configuraciones' => 'required|array',
            'logo_archivo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'certificado_archivo' => 'nullable|file|mimes:pem,p12,pfx|max:5120', // 5MB máximo
        ]);
        
        if ($request->hasFile('logo_archivo')) {
            $logo = $request->file('logo_archivo');
            $nombreLogo = time() . '_logo.' . $logo->getClientOriginalExtension();
            $ruta = $logo->storeAs('configuracion', $nombreLogo, 'public');

            $configLogo = Configuracion::where('clave', 'logo')->first();
            if ($configLogo && $configLogo->valor && strpos($configLogo->valor, 'storage/') === 0) {
                $rutaAnterior = str_replace('storage/', '', $configLogo->valor);
                if (Storage::disk('public')->exists($rutaAnterior)) {
                    Storage::disk('public')->delete($rutaAnterior);
                }
            }
            Configuracion::establecer('logo', 'storage/' . $ruta, 'text', 'URL del logo', 'empresa');
        }

        // Manejar subida de certificado
        if ($request->hasFile('certificado_archivo')) {
            $certificado = $request->file('certificado_archivo');
            $extension = $certificado->getClientOriginalExtension();
            $nombreCertificado = 'certificado_' . time() . '.' . $extension;
            
            // Guardar en storage/app/certificados (fuera de public para seguridad)
            $ruta = $certificado->storeAs('certificados', $nombreCertificado);
            $rutaCompleta = storage_path('app/' . $ruta);

            // Eliminar certificado anterior si existe
            $configCertificado = Configuracion::where('clave', 'greenter_ruta_certificado')->first();
            if ($configCertificado && $configCertificado->valor && file_exists($configCertificado->valor)) {
                // Solo eliminar si está en storage/app/certificados (no eliminar rutas absolutas externas)
                if (strpos($configCertificado->valor, storage_path('app/certificados')) === 0) {
                    @unlink($configCertificado->valor);
                }
            }

            Configuracion::establecer('greenter_ruta_certificado', $rutaCompleta, 'text', 'Ruta al certificado digital', 'facturacion_electronica');
        }

        // Guardar solo los valores, no la estructura
        foreach ($request->configuraciones as $clave => $valor) {
            // Saltar logo si se subió un archivo
            if ($clave === 'logo' && $request->hasFile('logo_archivo')) {
                continue;
            }

            // Determinar el tipo basado en el valor
            $tipo = 'text';
            if (is_numeric($valor) && (strpos($valor, '.') !== false || is_float($valor))) {
                $tipo = 'number';
            } elseif (in_array($clave, [
                'incluir_impuesto_precio', 'requiere_autorizacion_descuento', 'control_stock_obligatorio',
                'permitir_venta_sin_stock', 'mostrar_logo_ticket', 'mostrar_codigo_qr',
                'notificar_nuevo_pedido', 'notificar_pedido_listo', 'sonido_notificacion',
                'cocina_habilitada', 'barra_habilitada', 'greenter_habilitado', 'greenter_modo_pruebas'
            ])) {
                $tipo = 'boolean';
                $valor = ($valor === 'true' || $valor === true || $valor === '1' || $valor === 1) ? 'true' : 'false';
            } elseif (in_array($clave, [
                'formato_moneda', 'formato_fecha', 'formato_hora', 'tamaño_ticket'
            ])) {
                $tipo = 'select';
            }

            // Determinar categoría basada en la clave
            $categoria = 'general';
            if (strpos($clave, 'greenter_') === 0) {
                $categoria = 'facturacion_electronica';
            } elseif (in_array($clave, ['nombre_empresa', 'ruc', 'direccion', 'telefono', 'email', 'logo'])) {
                $categoria = 'empresa';
            } elseif (in_array($clave, ['porcentaje_impuesto', 'nombre_impuesto', 'incluir_impuesto_precio'])) {
                $categoria = 'impuestos';
            } elseif (in_array($clave, ['descuento_maximo', 'requiere_autorizacion_descuento', 'limite_autorizacion_descuento'])) {
                $categoria = 'descuentos';
            } elseif (in_array($clave, ['simbolo_moneda', 'nombre_moneda', 'formato_moneda'])) {
                $categoria = 'moneda';
            } elseif (in_array($clave, ['formato_fecha', 'formato_hora', 'tiempo_inactividad_cancelacion', 'timeout_sesion', 'tiempo_refresh_cocina', 'tiempo_refresh_barra'])) {
                $categoria = 'sistema';
            } elseif (in_array($clave, ['alerta_stock_bajo', 'control_stock_obligatorio', 'permitir_venta_sin_stock'])) {
                $categoria = 'inventario';
            } elseif (in_array($clave, ['impresora_ticket', 'tamaño_ticket', 'mostrar_logo_ticket', 'mostrar_codigo_qr'])) {
                $categoria = 'impresion';
            } elseif (in_array($clave, ['notificar_nuevo_pedido', 'notificar_pedido_listo', 'sonido_notificacion'])) {
                $categoria = 'notificaciones';
            } elseif (in_array($clave, ['cocina_habilitada', 'barra_habilitada'])) {
                $categoria = 'operacion';
            }

            // Guardar o actualizar solo el valor
            Configuracion::updateOrCreate(
                ['clave' => $clave],
                ['valor' => $valor, 'tipo' => $tipo, 'categoria' => $categoria]
            );

            // Invalidar caché
            \Illuminate\Support\Facades\Cache::forget('config_' . $clave);
        }

        AuditoriaService::registrar(
            'actualizar_configuracion',
            'configuraciones',
            null,
            "Configuración actualizada"
        );

        return redirect()->route('configuracion.index')->with('success', __('common.configuration_updated'));
    }
}

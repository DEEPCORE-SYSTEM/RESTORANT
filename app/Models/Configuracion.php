<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Configuracion extends Model
{
    public const CLAVES_SENSIBLES = [
        'greenter_clave_sol',
        'greenter_certificado_password',
    ];

    private const CACHE_NOT_FOUND = '__CONFIG_NOT_FOUND__';

    protected $table = 'configuraciones';

    protected $fillable = [
        'clave',
        'valor',
        'tipo',
        'descripcion',
        'categoria',
    ];

    public static function esClaveSensible(string $clave): bool
    {
        return in_array($clave, self::CLAVES_SENSIBLES, true);
    }

    public static function obtener($clave, $default = null)
    {
        $cacheKey = 'config_' . $clave;

        $cached = Cache::remember(
            $cacheKey,
            config('cache.default_ttl', 3600),
            function () use ($clave) {
                $config = self::where('clave', $clave)->first();

                if (!$config) {
                    return self::CACHE_NOT_FOUND;
                }

                $valorBruto = $config->valor;

                if (self::esClaveSensible((string) $clave) && is_string($valorBruto) && $valorBruto !== '') {
                    try {
                        $valorBruto = Crypt::decryptString($valorBruto);
                    } catch (DecryptException) {
                        // Compatibilidad con registros previos almacenados en texto plano
                    }
                }

                switch ($config->tipo) {
                    case 'number':
                        return (float) $valorBruto;
                    case 'boolean':
                        return filter_var($valorBruto, FILTER_VALIDATE_BOOLEAN);
                    case 'json':
                        return json_decode($valorBruto, true);
                    default:
                        return $valorBruto;
                }
            }
        );

        return $cached === self::CACHE_NOT_FOUND ? $default : $cached;
    }

    public static function tieneValor(string $clave): bool
    {
        $valor = self::obtener($clave, '');
        return is_string($valor) ? $valor !== '' : !empty($valor);
    }

    public static function establecer($clave, $valor, $tipo = 'text', $descripcion = null, $categoria = 'general')
    {
        $valorGuardar = is_array($valor) ? json_encode($valor) : $valor;

        if (self::esClaveSensible((string) $clave) && is_string($valorGuardar) && $valorGuardar !== '') {
            $valorGuardar = Crypt::encryptString($valorGuardar);
        }

        $resultado = self::updateOrCreate(
            ['clave' => $clave],
            [
                'valor' => $valorGuardar,
                'tipo' => $tipo,
                'descripcion' => $descripcion,
                'categoria' => $categoria,
            ]
        );

        // Invalidar caché después de guardar
        Cache::forget('config_' . $clave);

        return $resultado;
    }


    public function getValorBooleanAttribute()
    {
        return filter_var($this->valor, FILTER_VALIDATE_BOOLEAN);
    }


    public function getOpcionesSelectAttribute()
    {
        $opciones = [];

        switch ($this->clave) {
            case 'tamaño_ticket':
                $opciones = [
                    '80mm' => '80mm (Ticket Estándar)',
                    '58mm' => '58mm (Ticket Pequeño)',
                    'A4' => 'A4 (Papel Normal)'
                ];
                break;
            case 'formato_moneda':
                $opciones = [
                    'prefix' => __('configuracion.formato_moneda_prefix'),
                    'suffix' => __('configuracion.formato_moneda_suffix'),
                ];
                break;
            case 'formato_fecha':
                $opciones = [
                    'd/m/Y' => 'DD/MM/YYYY',
                    'Y-m-d' => 'YYYY-MM-DD',
                    'm/d/Y' => 'MM/DD/YYYY',
                ];
                break;
            case 'formato_hora':
                $opciones = [
                    'H:i' => __('configuracion.formato_hora_24'),
                    'h:i A' => __('configuracion.formato_hora_12'),
                ];
                break;
        }

        return $opciones;
    }


    public function getEsLogoArchivoAttribute()
    {
        return $this->clave === 'logo'
            && $this->valor
            && strpos($this->valor, 'storage/') === 0;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $fillable = [
        'clave',
        'valor',
        'tipo',
        'descripcion',
        'categoria',
    ];


    public static function obtener($clave, $default = null)
    {
        $cacheKey = 'config_' . $clave;
        
        $valor = \Illuminate\Support\Facades\Cache::remember(
            $cacheKey,
            config('cache.default_ttl', 3600),
            function () use ($clave, $default) {
                $config = self::where('clave', $clave)->first();

                if (!$config) {
                    return $default;
                }

                switch ($config->tipo) {
                    case 'number':
                        return (float) $config->valor;
                    case 'boolean':
                        return filter_var($config->valor, FILTER_VALIDATE_BOOLEAN);
                    case 'json':
                        return json_decode($config->valor, true);
                    default:
                        return $config->valor;
                }
            }
        );
        
        return $valor;
    }

    public static function establecer($clave, $valor, $tipo = 'text', $descripcion = null, $categoria = 'general')
    {
        $resultado = self::updateOrCreate(
            ['clave' => $clave],
            [
                'valor' => is_array($valor) ? json_encode($valor) : $valor,
                'tipo' => $tipo,
                'descripcion' => $descripcion,
                'categoria' => $categoria,
            ]
        );

        // Invalidar caché después de guardar
        \Illuminate\Support\Facades\Cache::forget('config_' . $clave);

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

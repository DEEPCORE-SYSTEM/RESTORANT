<?php

/**
 * Configuración de Greenter para Facturación Electrónica
 * 
 * Este archivo sigue la estructura recomendada en la documentación oficial:
 * https://greenter.dev/starter/
 */

use Greenter\Ws\Services\SunatEndpoints;
use Greenter\See;

return [
    /*
    |--------------------------------------------------------------------------
    | Certificado Digital
    |--------------------------------------------------------------------------
    |
    | Ruta al certificado digital en formato PEM.
    | Para pruebas, se usa el certificado de prueba de Greenter.
    | En producción, usa tu certificado real emitido por una entidad certificadora.
    |
    */
    'certificate_path' => env('GREENTER_CERTIFICATE_PATH', storage_path('app/certificados/certificate.pem')),

    /*
    |--------------------------------------------------------------------------
    | Endpoint de SUNAT
    |--------------------------------------------------------------------------
    |
    | FE_BETA: Entorno de pruebas (BETA)
    | FE_PRODUCCION: Entorno de producción
    |
    */
    'endpoint' => env('GREENTER_MODO_PRUEBAS', true) ? SunatEndpoints::FE_BETA : SunatEndpoints::FE_PRODUCCION,

    /*
    |--------------------------------------------------------------------------
    | Credenciales Clave SOL (Pruebas)
    |--------------------------------------------------------------------------
    |
    | Para pruebas, SUNAT proporciona estas credenciales:
    | RUC: 20000000001
    | Usuario: MODDATOS
    | Contraseña: moddatos
    |
    | En producción, usa tus credenciales reales.
    |
    */
    'ruc' => env('GREENTER_RUC', '20000000001'),
    'usuario_sol' => env('GREENTER_USUARIO_SOL', 'MODDATOS'),
    'clave_sol' => env('GREENTER_CLAVE_SOL', 'moddatos'),

    /*
    |--------------------------------------------------------------------------
    | Configuración Adicional
    |--------------------------------------------------------------------------
    */
    'modo_pruebas' => env('GREENTER_MODO_PRUEBAS', true),
];



<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsultaDocumentoService
{
    public function consultarRUC(string $ruc): ?array
    {
        try {
            $ruc = preg_replace('/[^0-9]/', '', $ruc);

            if (strlen($ruc) !== 11) {
                throw new Exception(__('clientes.ruc_must_be_11_digits'));
            }

            $apiUrl = config('services.sunat.api_url', 'https://api.apis.net.pe/v1/');
            $apiToken = config('services.sunat.api_token', '');
            $timeout = config('services.sunat.timeout', 30);
            $verifySsl = (bool) config('services.sunat.verify_ssl', true);

            $url = rtrim($apiUrl, '/').'/ruc';
            $headers = ['Accept' => 'application/json'];

            if (! empty($apiToken)) {
                $headers['Authorization'] = 'Bearer '.$apiToken;
            }

            $response = Http::timeout($timeout)
                ->withOptions(['verify' => $verifySsl])
                ->withHeaders($headers)
                ->get($url, ['numero' => $ruc]);

            if ($response->successful()) {
                $data = $response->json();
                $resultado = $this->parsearRespuestaRUC($data);

                if ($resultado) {
                    return $resultado;
                }
            }

            return $this->consultarRUCAlternativo($ruc);
        } catch (Exception $e) {
            Log::warning('Error al consultar RUC', ['ruc' => $ruc, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function parsearRespuestaRUC(array $data): ?array
    {
        $datos = null;

        if (isset($data['numeroDocumento']) || isset($data['nombre'])) {
            $direccionCompleta = $data['direccion'] ?? '';
            if (isset($data['viaTipo']) && isset($data['viaNombre'])) {
                $direccionCompleta = trim(
                    ($data['viaTipo'] ?? '').' '.
                    ($data['viaNombre'] ?? '').' '.
                    ($data['numero'] ?? '').' '.
                    (! empty($data['interior']) ? 'INT. '.$data['interior'] : '')
                );
            }

            $datos = [
                'razon_social' => $data['nombre'] ?? null,
                'nombre_comercial' => null,
                'estado' => $data['estado'] ?? null,
                'condicion' => $data['condicion'] ?? null,
                'direccion' => trim($direccionCompleta) ?: $data['direccion'] ?? null,
                'ubigeo' => $data['ubigeo'] ?? null,
                'distrito' => $data['distrito'] ?? null,
                'provincia' => $data['provincia'] ?? null,
                'departamento' => $data['departamento'] ?? null,
            ];
        } elseif (isset($data['data']) && is_array($data['data'])) {
            $datos = $this->parsearDatosRUC($data['data']);
        } elseif (isset($data['result']) && is_array($data['result'])) {
            $datos = $this->parsearDatosRUC($data['result']);
        }

        return $datos;
    }

    private function parsearDatosRUC(array $data): ?array
    {
        if (! isset($data['razonSocial']) && ! isset($data['numeroDocumento'])) {
            return null;
        }

        return [
            'razon_social' => $data['razonSocial'] ?? null,
            'nombre_comercial' => $data['nombreComercial'] ?? null,
            'estado' => $data['estado'] ?? null,
            'condicion' => $data['condicion'] ?? null,
            'direccion' => $this->formatearDireccion($data),
            'ubigeo' => $data['ubigeo'] ?? null,
            'distrito' => $data['distrito'] ?? null,
            'provincia' => $data['provincia'] ?? null,
            'departamento' => $data['departamento'] ?? null,
        ];
    }

    private function formatearDireccion(array $data): ?string
    {
        $partes = [];
        $direccion = $data['direccion']
            ?? $data['direccionCompleta']
            ?? $data['direccionDomicilioFiscal']
            ?? $data['domicilioFiscal']
            ?? null;

        if ($direccion) {
            $partes[] = $direccion;
        }

        foreach (['distrito', 'provincia', 'departamento'] as $campo) {
            $valor = $data[$campo] ?? $data[$campo.'DomicilioFiscal'] ?? null;
            if ($valor) {
                $partes[] = $valor;
            }
        }

        return ! empty($partes) ? implode(', ', $partes) : null;
    }

    private function consultarRUCAlternativo(string $ruc): ?array
    {
        try {
            $response = Http::timeout(10)->get("https://api.sunat.cloud/ruc/{$ruc}");

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['success']) && $data['success'] === true && isset($data['result'])) {
                    $result = $data['result'];

                    return [
                        'razon_social' => $result['razon_social'] ?? null,
                        'nombre_comercial' => $result['nombre_comercial'] ?? null,
                        'estado' => $result['estado'] ?? null,
                        'condicion' => $result['condicion'] ?? null,
                        'direccion' => $result['direccion'] ?? null,
                        'ubigeo' => $result['ubigeo'] ?? null,
                        'distrito' => $result['distrito'] ?? null,
                        'provincia' => $result['provincia'] ?? null,
                        'departamento' => $result['departamento'] ?? null,
                    ];
                }
            }
        } catch (Exception $e) {
            // Silenciar errores del método alternativo
        }

        return null;
    }

    public function consultarDNI(string $dni): ?array
    {
        try {
            $dni = preg_replace('/[^0-9]/', '', $dni);

            if (strlen($dni) !== 8) {
                throw new Exception(__('clientes.dni_must_be_8_digits'));
            }

            $apiUrl = config('services.sunat.api_url', 'https://api.apis.net.pe/v1/');
            $apiToken = config('services.sunat.api_token', '');
            $timeout = config('services.sunat.timeout', 30);
            $verifySsl = (bool) config('services.sunat.verify_ssl', true);

            if (empty($apiToken)) {
                return $this->consultarDNIAlternativo($dni);
            }

            $url = rtrim($apiUrl, '/').'/dni';
            $headers = [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$apiToken,
            ];

            $response = Http::timeout($timeout)
                ->withOptions(['verify' => $verifySsl])
                ->withHeaders($headers)
                ->get($url, ['numero' => $dni]);

            if ($response->successful()) {
                try {
                    $data = $response->json();
                    $resultado = $this->parsearRespuestaDNI($data);

                    if ($resultado) {
                        return $resultado;
                    }
                } catch (\Exception $e) {
                    Log::error('Error al parsear JSON DNI', ['dni' => $dni, 'error' => $e->getMessage()]);
                }
            }

            return $this->consultarDNIAlternativo($dni);
        } catch (Exception $e) {
            Log::warning('Error al consultar DNI', ['dni' => $dni, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function parsearRespuestaDNI(array $data): ?array
    {
        $persona = null;

        if (isset($data['nombres']) || isset($data['numeroDocumento']) || isset($data['nombre'])) {
            $persona = $data;
        } elseif (isset($data['data']) && is_array($data['data'])) {
            $persona = $data['data'];
        } elseif (isset($data['result']) && is_array($data['result'])) {
            $persona = $data['result'];
        }

        if (! $persona) {
            return null;
        }

        $nombres = $persona['nombres'] ?? $persona['nombre'] ?? '';
        $apellidoPaterno = $persona['apellidoPaterno'] ?? $persona['apellido_paterno'] ?? '';
        $apellidoMaterno = $persona['apellidoMaterno'] ?? $persona['apellido_materno'] ?? '';
        $nombreCompleto = trim($nombres.' '.$apellidoPaterno.' '.$apellidoMaterno);

        if (empty($nombreCompleto)) {
            return null;
        }

        return [
            'nombre' => $nombreCompleto,
            'nombres' => $nombres ?: null,
            'apellido_paterno' => $apellidoPaterno ?: null,
            'apellido_materno' => $apellidoMaterno ?: null,
        ];
    }

    private function consultarDNIAlternativo(string $dni): ?array
    {
        try {
            $apiperuToken = config('services.apiperu.token', '');

            if (! empty($apiperuToken)) {
                $response = Http::timeout(10)
                    ->withHeaders([
                        'Authorization' => 'Bearer '.$apiperuToken,
                        'Accept' => 'application/json',
                    ])
                    ->get("https://apiperu.dev/api/dni/{$dni}");

                if ($response->successful()) {
                    $data = $response->json();

                    if (isset($data['success']) && $data['success'] === true && isset($data['data'])) {
                        return $this->parsearRespuestaDNI(['data' => $data['data']]);
                    }
                }
            }

            $resultado = $this->consultarDNIGratuito($dni, 'https://peruapis.com/api/v1/dni', ['documento' => $dni]);

            if ($resultado) {
                return $resultado;
            }

            $apiUrl = config('services.sunat.api_url', 'https://api.apis.net.pe/v1/');
            $url = rtrim($apiUrl, '/').'/dni';

            return $this->consultarDNIGratuito($dni, $url, ['numero' => $dni]);
        } catch (Exception $e) {
            Log::warning('Error en método alternativo DNI', ['dni' => $dni, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function consultarDNIGratuito(string $dni, string $url, array $params): ?array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['Accept' => 'application/json'])
                ->get($url, $params);

            if ($response->successful()) {
                $data = $response->json();

                return $this->parsearRespuestaDNI($data);
            }
        } catch (Exception $e) {
            // Silenciar errores
        }

        return null;
    }

    public function consultar(string $tipoDocumento, string $numeroDocumento): ?array
    {
        return match ($tipoDocumento) {
            'ruc' => $this->consultarRUC($numeroDocumento),
            'dni' => $this->consultarDNI($numeroDocumento),
            default => null,
        };
    }
}

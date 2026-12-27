<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Cliente;
use App\Models\Configuracion;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Company;
use Greenter\Model\Company\Address;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\XMLSecLibs\Certificate\X509Certificate;
use Greenter\XMLSecLibs\Certificate\X509ContentType;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Exception;

class GreenterService
{
    private ?See $see = null;
    private bool $habilitado;
    private bool $modoPruebas;
    private string $rutaCertificado;
    private string $ruc;
    private string $usuarioSol;
    private string $claveSol;

    public function __construct()
    {
        $this->habilitado = Configuracion::obtener('greenter_habilitado', false);
        $this->modoPruebas = Configuracion::obtener('greenter_modo_pruebas', true);
        
        // Si no hay certificado configurado y estamos en modo pruebas, usar el certificado de prueba
        $rutaConfigurada = Configuracion::obtener('greenter_ruta_certificado', '');
        if (empty($rutaConfigurada) && $this->modoPruebas) {
            $certificadoPrueba = storage_path('app/certificados/certificate.pem');
            if (file_exists($certificadoPrueba)) {
                $this->rutaCertificado = $certificadoPrueba;
            } else {
                $this->rutaCertificado = '';
            }
        } else {
            $this->rutaCertificado = $rutaConfigurada;
        }
        
        // Si no hay credenciales configuradas y estamos en modo pruebas, usar las de prueba
        $rucConfigurado = Configuracion::obtener('greenter_ruc', '');
        if (empty($rucConfigurado) && $this->modoPruebas) {
            $this->ruc = '20000000001';
            $this->usuarioSol = 'MODDATOS';
            $this->claveSol = 'moddatos';
        } else {
            $this->ruc = $rucConfigurado;
            $this->usuarioSol = Configuracion::obtener('greenter_usuario_sol', '');
            $this->claveSol = Configuracion::obtener('greenter_clave_sol', '');
        }
    }

    /**
     * Obtiene la instancia de See configurada
     */
    private function obtenerSee(): See
    {
        if ($this->see !== null) {
            return $this->see;
        }

        if (!$this->habilitado) {
            throw new Exception('La facturación electrónica con Greenter no está habilitada');
        }

        // En modo pruebas, usar valores por defecto si no están configurados
        if ($this->modoPruebas) {
            if (empty($this->rutaCertificado)) {
                $certificadoPrueba = storage_path('app/certificados/certificate.pem');
                if (file_exists($certificadoPrueba)) {
                    $this->rutaCertificado = $certificadoPrueba;
                } else {
                    throw new Exception('No se encontró el certificado de prueba. Por favor, descarga el certificado de prueba de Greenter o configura uno en Configuración.');
                }
            }
            if (empty($this->ruc)) {
                $this->ruc = '20000000001';
            }
            if (empty($this->usuarioSol)) {
                $this->usuarioSol = 'MODDATOS';
            }
            if (empty($this->claveSol)) {
                $this->claveSol = 'moddatos';
            }
        } else {
            // En producción, todas las credenciales son obligatorias
            if (empty($this->rutaCertificado) || empty($this->ruc) || empty($this->usuarioSol) || empty($this->claveSol)) {
                throw new Exception('Las credenciales de Greenter no están configuradas correctamente');
            }
        }

        $see = new See();
        
        // Cargar certificado
        if (str_ends_with($this->rutaCertificado, '.pem')) {
            // Certificado PEM
            $certificado = file_get_contents($this->rutaCertificado);
            if ($certificado === false) {
                throw new Exception('No se pudo leer el certificado PEM');
            }
            $see->setCertificate($certificado);
        } elseif (str_ends_with($this->rutaCertificado, '.p12') || str_ends_with($this->rutaCertificado, '.pfx')) {
            // Certificado PKCS#12
            $password = Configuracion::obtener('greenter_certificado_password', '');
            $pfx = file_get_contents($this->rutaCertificado);
            if ($pfx === false) {
                throw new Exception('No se pudo leer el certificado PKCS#12');
            }
            $certificate = new X509Certificate($pfx, $password);
            $see->setCertificate($certificate->export(X509ContentType::PEM));
        } else {
            throw new Exception('Formato de certificado no soportado. Use .pem, .p12 o .pfx');
        }

        // Configurar endpoint según modo (pruebas o producción)
        $endpoint = $this->modoPruebas 
            ? SunatEndpoints::FE_BETA 
            : SunatEndpoints::FE_PRODUCCION;
        
        $see->setService($endpoint);
        $see->setClaveSOL($this->ruc, $this->usuarioSol, $this->claveSol);

        $this->see = $see;
        return $this->see;
    }

    /**
     * Emite una boleta electrónica a través de Greenter/SUNAT
     */
    public function emitirBoletaElectronica(Pedido $pedido): array
    {
        try {
            // Cargar relaciones necesarias
            $pedido->load('detalles.producto', 'cliente');
            $cliente = $pedido->cliente;
            
            // Para boletas, si no hay cliente, usar consumidor final
            if (!$cliente) {
                $cliente = (object) [
                    'id' => null,
                    'nombre_completo' => 'CONSUMIDOR FINAL',
                    'tipo_documento' => '1', // DNI
                    'numero_documento' => '00000000',
                ];
            }

            $configuracion = $this->obtenerDatosEmpresa();
            $see = $this->obtenerSee();

            // Crear comprobante electrónico (boleta)
            $invoice = $this->crearBoletaElectronica($pedido, $cliente, $configuracion);

            // Enviar a SUNAT
            Log::info('Enviando boleta a SUNAT', [
                'pedido_id' => $pedido->id,
                'endpoint' => $this->modoPruebas ? 'FE_BETA' : 'FE_PRODUCCION',
                'ruc' => $this->ruc,
            ]);
            
            $result = $see->send($invoice);
            
            Log::info('Respuesta recibida de SUNAT para boleta', [
                'pedido_id' => $pedido->id,
                'exito' => $result->isSuccess(),
            ]);

            // Guardar XML firmado
            $xmlContent = $see->getFactory()->getLastXml();
            $nombreXml = $invoice->getName() . '.xml';
            Storage::put("facturas_electronicas/{$nombreXml}", $xmlContent);

            // Verificar respuesta
            if (!$result->isSuccess()) {
                $error = $result->getError();
                $codigoError = $error->getCode();
                $mensajeError = $error->getMessage();
                
                Log::error('Error al enviar boleta a SUNAT', [
                    'pedido_id' => $pedido->id,
                    'codigo' => $codigoError,
                    'mensaje' => $mensajeError,
                ]);

                // Determinar si es un error HTTP (conexión) o un error de validación de SUNAT
                $esErrorHttp = stripos($codigoError, 'HTTP') !== false || 
                               stripos($mensajeError, 'Bad Gateway') !== false ||
                               stripos($mensajeError, '502') !== false ||
                               stripos($mensajeError, 'timeout') !== false ||
                               stripos($mensajeError, 'connection') !== false ||
                               stripos($mensajeError, 'connect') !== false;

                // Solo intentar obtener CDR si NO es un error HTTP (los errores HTTP no tienen CDR)
                $cdrZip = null;
                $cdrInfo = null;
                if (!$esErrorHttp) {
                    try {
                        $cdrZip = $result->getCdrZip();
                        if ($cdrZip) {
                            $nombreCdr = 'R-' . $invoice->getName() . '.zip';
                            Storage::put("facturas_electronicas/{$nombreCdr}", $cdrZip);
                            
                            // Intentar leer el CDR para obtener más información
                            try {
                                $cdr = $result->getCdrResponse();
                                if ($cdr) {
                                    $cdrInfo = [
                                        'codigo' => method_exists($cdr, 'getCode') ? $cdr->getCode() : null,
                                        'descripcion' => method_exists($cdr, 'getDescription') ? $cdr->getDescription() : null,
                                    ];
                                }
                            } catch (\Exception $e) {
                                Log::warning('No se pudo leer CDR después de error', [
                                    'pedido_id' => $pedido->id,
                                    'error' => $e->getMessage(),
                                ]);
                            }
                        }
                    } catch (\Exception $e) {
                        // Ignorar si no se puede obtener el CDR
                        Log::debug('No se pudo obtener CDR (error HTTP esperado)', [
                            'pedido_id' => $pedido->id,
                        ]);
                    }
                }

                // Mensaje mejorado según el tipo de error
                $mensajeFinal = $mensajeError;
                if ($esErrorHttp) {
                    if (stripos($mensajeError, 'Bad Gateway') !== false || stripos($mensajeError, '502') !== false) {
                        $mensajeFinal = "Error de conexión con SUNAT (Bad Gateway). Los servidores de SUNAT pueden estar temporalmente no disponibles. Por favor, intenta nuevamente en unos minutos.";
                    } elseif (stripos($mensajeError, 'timeout') !== false || stripos($mensajeError, 'timed out') !== false) {
                        $mensajeFinal = "Tiempo de espera agotado al comunicarse con SUNAT. Por favor, intenta nuevamente.";
                    } else {
                        $mensajeFinal = "Error de conexión con SUNAT. Verifica tu conexión a internet e intenta nuevamente.";
                    }
                }

                return [
                    'exito' => false,
                    'estado' => 'error',
                    'mensaje_error' => "Código: {$codigoError}, Mensaje: {$mensajeFinal}",
                    'codigo_error' => $codigoError,
                    'respuesta_completa' => $cdrInfo,
                    'tiene_cdr' => $cdrZip !== null,
                    'es_error_http' => $esErrorHttp,
                ];
            }

            // Guardar CDR
            $cdrZip = $result->getCdrZip();
            if ($cdrZip) {
                $nombreCdr = 'R-' . $invoice->getName() . '.zip';
                Storage::put("facturas_electronicas/{$nombreCdr}", $cdrZip);
                
                Log::info('CDR recibido de SUNAT para boleta', [
                    'pedido_id' => $pedido->id,
                    'archivo_cdr' => $nombreCdr,
                    'tamaño' => strlen($cdrZip) . ' bytes',
                ]);
            }

            // Leer CDR
            $cdr = $result->getCdrResponse();
            $code = (int) $cdr->getCode();
            
            Log::info('Respuesta CDR de SUNAT para boleta', [
                'pedido_id' => $pedido->id,
                'codigo_cdr' => $code,
                'descripcion' => $cdr->getDescription(),
            ]);

            // Procesar observaciones
            $observaciones = [];
            $notes = $cdr->getNotes() ?? [];
            
            if (is_array($notes) && count($notes) > 0) {
                foreach ($notes as $note) {
                    if (is_object($note) && method_exists($note, 'getMessage')) {
                        $observaciones[] = [
                            'codigo' => method_exists($note, 'getCode') ? $note->getCode() : null,
                            'mensaje' => $note->getMessage(),
                        ];
                    } elseif (is_string($note)) {
                        $observaciones[] = [
                            'codigo' => null,
                            'mensaje' => $note,
                        ];
                    } elseif (is_array($note)) {
                        $observaciones[] = [
                            'codigo' => $note['code'] ?? $note['codigo'] ?? null,
                            'mensaje' => $note['message'] ?? $note['mensaje'] ?? json_encode($note),
                        ];
                    }
                }
            }

            // Determinar estado
            $estado = 'aceptada';
            $mensajeError = null;

            if ($code === 0) {
                $estado = 'aceptada';
                if (count($observaciones) > 0) {
                    $mensajes = array_column($observaciones, 'mensaje');
                    $mensajeError = 'Aceptada con observaciones: ' . implode(', ', $mensajes);
                }
            } elseif ($code >= 2000 && $code <= 3999) {
                $estado = 'rechazada';
                $mensajeError = $cdr->getDescription();
            } else {
                $estado = 'error';
                $mensajeError = "CDR inválido. Código: {$code}, Descripción: {$cdr->getDescription()}";
            }

            // Obtener CUFE del XML
            $cufe = $this->extraerCUFE($xmlContent);
            
            // Generar código QR
            $qrCode = $this->generarCodigoQR($invoice, $cdr, $cufe, $configuracion);

            return [
                'exito' => $code === 0,
                'cufe' => $cufe,
                'qr_code' => $qrCode,
                'url_factura' => null,
                'estado' => $estado,
                'mensaje_error' => $mensajeError,
                'codigo_cdr' => $code,
                'descripcion_cdr' => $cdr->getDescription(),
                'respuesta_completa' => [
                    'codigo' => $code,
                    'descripcion' => $cdr->getDescription(),
                    'observaciones' => $observaciones,
                ],
            ];
        } catch (Exception $e) {
            Log::error('Excepción al emitir boleta electrónica con Greenter', [
                'pedido_id' => $pedido->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'exito' => false,
                'estado' => 'error',
                'mensaje_error' => $e->getMessage(),
                'respuesta_completa' => null,
            ];
        }
    }

    /**
     * Emite una factura electrónica a través de Greenter/SUNAT
     */
    public function emitirFacturaElectronica(Factura $factura): array
    {
        try {
            // Cargar relaciones necesarias
            $factura->load('pedido.detalles.producto', 'pedido.cliente');
            $pedido = $factura->pedido;
            $cliente = $pedido->cliente;
            
            if (!$cliente) {
                throw new Exception('El pedido no tiene un cliente asociado');
            }

            $configuracion = $this->obtenerDatosEmpresa();
            $see = $this->obtenerSee();

            // Crear comprobante electrónico
            $invoice = $this->crearFacturaElectronica($factura, $pedido, $cliente, $configuracion);

            // Enviar a SUNAT (conexión REAL, no hardcodeado)
            // Este método realmente se conecta al servidor de SUNAT y envía la factura
            Log::info('Enviando factura a SUNAT', [
                'factura_id' => $factura->id,
                'numero_factura' => $factura->numero_factura,
                'endpoint' => $this->modoPruebas ? 'FE_BETA' : 'FE_PRODUCCION',
                'ruc' => $this->ruc,
            ]);
            
            $result = $see->send($invoice);
            
            Log::info('Respuesta recibida de SUNAT', [
                'factura_id' => $factura->id,
                'exito' => $result->isSuccess(),
            ]);

            // Guardar XML firmado
            $xmlContent = $see->getFactory()->getLastXml();
            $nombreXml = $invoice->getName() . '.xml';
            Storage::put("facturas_electronicas/{$nombreXml}", $xmlContent);

            // Verificar respuesta
            if (!$result->isSuccess()) {
                $error = $result->getError();
                $codigoError = $error->getCode();
                $mensajeError = $error->getMessage();
                
                Log::error('Error al enviar factura a SUNAT', [
                    'factura_id' => $factura->id,
                    'codigo' => $codigoError,
                    'mensaje' => $mensajeError,
                ]);

                // Determinar si es un error HTTP (conexión) o un error de validación de SUNAT
                $esErrorHttp = stripos($codigoError, 'HTTP') !== false || 
                               stripos($mensajeError, 'Bad Gateway') !== false ||
                               stripos($mensajeError, '502') !== false ||
                               stripos($mensajeError, 'timeout') !== false ||
                               stripos($mensajeError, 'connection') !== false ||
                               stripos($mensajeError, 'connect') !== false;

                // Solo intentar obtener CDR si NO es un error HTTP (los errores HTTP no tienen CDR)
                $cdrZip = null;
                $cdrInfo = null;
                if (!$esErrorHttp) {
                    try {
                        $cdrZip = $result->getCdrZip();
                        if ($cdrZip) {
                            $nombreCdr = 'R-' . $invoice->getName() . '.zip';
                            Storage::put("facturas_electronicas/{$nombreCdr}", $cdrZip);
                            
                            // Intentar leer el CDR para obtener más información
                            try {
                                $cdr = $result->getCdrResponse();
                                if ($cdr) {
                                    $cdrInfo = [
                                        'codigo' => method_exists($cdr, 'getCode') ? $cdr->getCode() : null,
                                        'descripcion' => method_exists($cdr, 'getDescription') ? $cdr->getDescription() : null,
                                    ];
                                }
                            } catch (\Exception $e) {
                                Log::warning('No se pudo leer CDR después de error', [
                                    'factura_id' => $factura->id,
                                    'error' => $e->getMessage(),
                                ]);
                            }
                        }
                    } catch (\Exception $e) {
                        // Ignorar si no se puede obtener el CDR
                        Log::debug('No se pudo obtener CDR (error HTTP esperado)', [
                            'factura_id' => $factura->id,
                        ]);
                    }
                }

                // Mensaje mejorado según el tipo de error
                $mensajeFinal = $mensajeError;
                if ($esErrorHttp) {
                    if (stripos($mensajeError, 'Bad Gateway') !== false || stripos($mensajeError, '502') !== false) {
                        $mensajeFinal = "Error de conexión con SUNAT (Bad Gateway). Los servidores de SUNAT pueden estar temporalmente no disponibles. Por favor, intenta nuevamente en unos minutos.";
                    } elseif (stripos($mensajeError, 'timeout') !== false || stripos($mensajeError, 'timed out') !== false) {
                        $mensajeFinal = "Tiempo de espera agotado al comunicarse con SUNAT. Por favor, intenta nuevamente.";
                    } else {
                        $mensajeFinal = "Error de conexión con SUNAT. Verifica tu conexión a internet e intenta nuevamente.";
                    }
                }

                return [
                    'exito' => false,
                    'estado' => 'error',
                    'mensaje_error' => "Código: {$codigoError}, Mensaje: {$mensajeFinal}",
                    'codigo_error' => $codigoError,
                    'respuesta_completa' => $cdrInfo,
                    'tiene_cdr' => $cdrZip !== null,
                    'es_error_http' => $esErrorHttp,
                ];
            }

            // Guardar CDR (Comprobante de Recepción de SUNAT)
            // El CDR es la respuesta REAL de SUNAT, no está hardcodeado
            $cdrZip = $result->getCdrZip();
            if ($cdrZip) {
                $nombreCdr = 'R-' . $invoice->getName() . '.zip';
                Storage::put("facturas_electronicas/{$nombreCdr}", $cdrZip);
                
                // Log para verificar que se recibió respuesta de SUNAT
                Log::info('CDR recibido de SUNAT', [
                    'factura_id' => $factura->id,
                    'archivo_cdr' => $nombreCdr,
                    'tamaño' => strlen($cdrZip) . ' bytes',
                ]);
            }

            // Leer CDR (respuesta REAL de SUNAT)
            // Este CDR viene directamente del servidor de SUNAT
            $cdr = $result->getCdrResponse();
            $code = (int) $cdr->getCode();
            
            // Log detallado de la respuesta de SUNAT
            Log::info('Respuesta CDR de SUNAT', [
                'factura_id' => $factura->id,
                'codigo_cdr' => $code,
                'descripcion' => $cdr->getDescription(),
                'fecha_respuesta' => method_exists($cdr, 'getResponseDate') ? $cdr->getResponseDate() : 'N/A',
            ]);

            // Determinar estado según código CDR
            $estado = 'aceptada';
            $mensajeError = null;

            // Procesar observaciones del CDR de forma segura
            $observaciones = [];
            $notes = $cdr->getNotes() ?? [];
            
            if (is_array($notes) && count($notes) > 0) {
                foreach ($notes as $note) {
                    if (is_object($note) && method_exists($note, 'getMessage')) {
                        // Es un objeto con método getMessage
                        $observaciones[] = [
                            'codigo' => method_exists($note, 'getCode') ? $note->getCode() : null,
                            'mensaje' => $note->getMessage(),
                        ];
                    } elseif (is_string($note)) {
                        // Es un string directo
                        $observaciones[] = [
                            'codigo' => null,
                            'mensaje' => $note,
                        ];
                    } elseif (is_array($note)) {
                        // Es un array
                        $observaciones[] = [
                            'codigo' => $note['code'] ?? $note['codigo'] ?? null,
                            'mensaje' => $note['message'] ?? $note['mensaje'] ?? json_encode($note),
                        ];
                    }
                }
            }

            if ($code === 0) {
                $estado = 'aceptada';
                // Factura aceptada, verificar si hay observaciones
                if (count($observaciones) > 0) {
                    $mensajes = array_column($observaciones, 'mensaje');
                    $mensajeError = 'Aceptada con observaciones: ' . implode(', ', $mensajes);
                }
            } elseif ($code >= 2000 && $code <= 3999) {
                $estado = 'rechazada';
                $mensajeError = $cdr->getDescription();
            } else {
                $estado = 'error';
                $mensajeError = "CDR inválido. Código: {$code}, Descripción: {$cdr->getDescription()}";
            }

            // Obtener CUFE del XML (el CUFE está en el XML firmado, no en el CDR)
            $cufe = $this->extraerCUFE($xmlContent);
            
            // Generar código QR
            $qrCode = $this->generarCodigoQR($invoice, $cdr, $cufe, $configuracion);

            return [
                'exito' => $code === 0,
                'cufe' => $cufe,
                'qr_code' => $qrCode,
                'url_factura' => null, // Greenter no proporciona URL, se genera el XML
                'estado' => $estado,
                'mensaje_error' => $mensajeError,
                'codigo_cdr' => $code,
                'descripcion_cdr' => $cdr->getDescription(),
                'respuesta_completa' => [
                    'codigo' => $code,
                    'descripcion' => $cdr->getDescription(),
                    'observaciones' => $observaciones,
                ],
            ];
        } catch (Exception $e) {
            Log::error('Excepción al emitir factura electrónica con Greenter', [
                'factura_id' => $factura->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'exito' => false,
                'estado' => 'error',
                'mensaje_error' => $e->getMessage(),
                'respuesta_completa' => null,
            ];
        }
    }

    /**
     * Crea el objeto Invoice de Greenter para una boleta electrónica
     */
    private function crearBoletaElectronica(
        Pedido $pedido,
        $cliente,
        array $configuracion
    ): Invoice {
        // Para boletas, generar número si no existe
        $numeroBoleta = $pedido->factura 
            ? $pedido->factura->numero_factura 
            : str_pad($pedido->id, 8, '0', STR_PAD_LEFT);
        
        // Parsear serie y correlativo
        $serie = 'B001'; // Serie por defecto para boletas
        $correlativo = $numeroBoleta;
        
        if (strpos($numeroBoleta, '-') !== false) {
            $partes = explode('-', $numeroBoleta, 2);
            if (count($partes) === 2) {
                $serie = trim($partes[0]);
                $correlativo = trim($partes[1]);
            }
        }
        
        // Validar serie (4 caracteres)
        if (strlen($serie) !== 4) {
            $serie = str_pad($serie, 4, '0', STR_PAD_LEFT);
        }
        
        // Validar correlativo - debe ser numérico y tener EXACTAMENTE 8 dígitos (requisito SUNAT)
        $correlativo = trim($correlativo);
        
        // Verificar que sea numérico
        if (!is_numeric($correlativo)) {
            throw new Exception("El correlativo debe ser numérico. Valor recibido: '{$correlativo}'");
        }
        
        // Convertir a entero para normalizar (eliminar ceros a la izquierda temporalmente)
        $correlativoInt = intval($correlativo);
        if ($correlativoInt <= 0) {
            $correlativo = '00000001';
        } else {
            // CRÍTICO: Rellenar con ceros a la izquierda hasta EXACTAMENTE 8 dígitos
            // SUNAT requiere que el correlativo tenga exactamente 8 dígitos
            $correlativo = str_pad((string) $correlativoInt, 8, '0', STR_PAD_LEFT);
        }
        
        // Validación final: el correlativo DEBE tener exactamente 8 dígitos
        if (strlen($correlativo) !== 8) {
            $correlativo = str_pad($correlativo, 8, '0', STR_PAD_LEFT);
        }
        
        if (strlen($correlativo) > 8) {
            throw new Exception("El correlativo no puede tener más de 8 dígitos. Valor: '{$correlativo}'");
        }
        
        // Log para depuración - IMPORTANTE: verificar que el correlativo tenga 8 dígitos
        Log::info('Formato de correlativo para boleta', [
            'pedido_id' => $pedido->id,
            'numero_boleta_original' => $numeroBoleta,
            'serie' => $serie,
            'correlativo_antes_parseo' => strpos($numeroBoleta, '-') !== false ? explode('-', $numeroBoleta)[1] : $numeroBoleta,
            'correlativo_formateado' => $correlativo,
            'longitud_correlativo' => strlen($correlativo),
            'id_completo_esperado' => $serie . '-' . $correlativo,
        ]);
        
        // Validación final antes de usar: asegurar que tiene exactamente 8 dígitos
        if (strlen($correlativo) !== 8) {
            throw new Exception("El correlativo debe tener exactamente 8 dígitos. Valor actual: '{$correlativo}' (longitud: " . strlen($correlativo) . ")");
        }

        // Cliente - Para BOLETAS, se puede usar DNI (no se fuerza RUC)
        $tipoDoc = is_object($cliente) && isset($cliente->tipo_documento) 
            ? $cliente->tipo_documento 
            : '1'; // DNI por defecto para boletas
        $numDoc = is_object($cliente) && isset($cliente->numero_documento) 
            ? $cliente->numero_documento 
            : '00000000';
        
        // Limpiar número de documento
        $numDocLimpio = preg_replace('/[^0-9]/', '', $numDoc);
        
        // Inferir tipo de documento si no está definido
        if (empty($tipoDoc) && !empty($numDocLimpio)) {
            if (strlen($numDocLimpio) === 11) {
                $tipoDoc = '6'; // RUC
            } elseif (strlen($numDocLimpio) === 8) {
                $tipoDoc = '1'; // DNI
            } else {
                $tipoDoc = '1'; // Por defecto DNI para boletas
            }
        } elseif (empty($tipoDoc)) {
            $tipoDoc = '1'; // Por defecto DNI para boletas
        }
        
        $tipoDocMapeado = $this->mapearTipoDocumento($tipoDoc);
        
        // Para boletas, validar longitud según tipo
        if ($tipoDocMapeado === '6' && strlen($numDocLimpio) !== 11) {
            $numDocLimpio = '00000000000';
        } elseif ($tipoDocMapeado === '1' && strlen($numDocLimpio) !== 8) {
            $numDocLimpio = '00000000';
        } elseif (empty($numDocLimpio)) {
            $numDocLimpio = $tipoDocMapeado === '6' ? '00000000000' : '00000000';
        }
        
        $nombreCliente = is_object($cliente) && isset($cliente->nombre_completo) 
            ? $cliente->nombre_completo 
            : 'CONSUMIDOR FINAL';
        
        $client = (new Client())
            ->setTipoDoc($tipoDocMapeado)
            ->setNumDoc($numDocLimpio)
            ->setRznSocial($nombreCliente);

        // Dirección de la empresa (misma lógica que facturas)
        $codigoLocal = Configuracion::obtener('greenter_codigo_local', '0000');
        $codigoLocal = strtoupper(trim($codigoLocal));
        $codigoLocal = preg_replace('/[^A-Z0-9]/', '', $codigoLocal);
        
        if (empty($codigoLocal) || strlen($codigoLocal) !== 4) {
            if ($this->modoPruebas) {
                $codigoLocal = '0000';
            } else {
                throw new Exception('El código de local debe tener exactamente 4 caracteres alfanuméricos.');
            }
        }
        
        // Validar dirección
        $direccion = trim($configuracion['direccion'] ?? '');
        if (empty($direccion)) {
            if ($this->modoPruebas) {
                $direccion = 'CALLE PRUEBA 123';
            } else {
                throw new Exception('La dirección de la empresa es obligatoria.');
            }
        }
        
        if (strlen($direccion) < 5) {
            if ($this->modoPruebas) {
                $direccion = 'CALLE PRUEBA 123';
            } else {
                throw new Exception('La dirección debe tener al menos 5 caracteres.');
            }
        }
        
        $direccion = preg_replace('/[^\p{L}\p{N}\s\-\.,]/u', '', $direccion);
        $direccion = preg_replace('/\s+/', ' ', $direccion);
        $direccion = trim($direccion);
        
        if (empty($direccion)) {
            $direccion = $this->modoPruebas ? 'CALLE PRUEBA 123' : throw new Exception('La dirección no puede estar vacía.');
        }
        
        $address = (new Address())
            ->setUbigueo(Configuracion::obtener('greenter_ubigeo', '150101'))
            ->setDepartamento(Configuracion::obtener('greenter_departamento', 'LIMA'))
            ->setProvincia(Configuracion::obtener('greenter_provincia', 'LIMA'))
            ->setDistrito(Configuracion::obtener('greenter_distrito', 'LIMA'))
            ->setUrbanizacion(Configuracion::obtener('greenter_urbanizacion', '-'))
            ->setDireccion($direccion)
            ->setCodLocal($codigoLocal);

        // Empresa emisora
        $rucEmpresa = Configuracion::obtener('greenter_ruc', '');
        if (empty($rucEmpresa)) {
            $rucEmpresa = $configuracion['ruc'];
        }
        
        if (empty($rucEmpresa)) {
            throw new Exception('El RUC de la empresa no está configurado.');
        }
        
        $company = (new Company())
            ->setRuc($rucEmpresa)
            ->setRazonSocial($configuracion['nombre_empresa'])
            ->setNombreComercial(Configuracion::obtener('greenter_nombre_comercial', $configuracion['nombre_empresa']))
            ->setAddress($address);

        // Crear detalles
        $porcentajeIGV = (float) Configuracion::obtener('porcentaje_impuesto', 18.00);
        $detalles = [];
        $mtoOperGravadas = 0;
        $mtoIGV = 0;

        foreach ($pedido->detalles as $detalle) {
            // IMPORTANTE: El precio que ingresa el usuario ya incluye IGV (precio final de venta)
            // Necesitamos hacer el cálculo inverso: dividir entre 1.18 para obtener el valor sin IGV
            $precioUnitarioConIGV = (float) ($detalle->precio_unitario ?? ($detalle->subtotal / $detalle->cantidad));
            
            // Cálculo inverso: dividir entre 1.18 para obtener el valor unitario SIN IGV
            $valorUnitarioSinIGV = (float) round($precioUnitarioConIGV / (1 + $porcentajeIGV / 100), 2);
            
            // Calcular base imponible (sin IGV) por ítem
            $mtoBaseItem = (float) round($valorUnitarioSinIGV * $detalle->cantidad, 2);
            
            // Aplicar descuento si existe
            $descuentoItem = (float) ($detalle->descuento ?? 0);
            $mtoBase = $mtoBaseItem - $descuentoItem;
            
            // Calcular IGV sobre la base con descuento
            $igvDetalle = (float) round($mtoBase * ($porcentajeIGV / 100), 2);
            
            $mtoOperGravadas += $mtoBase;
            $mtoIGV += $igvDetalle;

            $item = (new SaleDetail())
                ->setCodProducto($detalle->producto->codigo ?? (string) $detalle->producto_id)
                ->setUnidad('NIU')
                ->setCantidad($detalle->cantidad)
                ->setMtoValorUnitario($valorUnitarioSinIGV) // Valor SIN IGV (cálculo inverso)
                ->setDescripcion($detalle->producto->nombre)
                ->setMtoBaseIgv($mtoBase)
                ->setPorcentajeIgv($porcentajeIGV)
                ->setIgv($igvDetalle)
                ->setTipAfeIgv('10')
                ->setTotalImpuestos($igvDetalle)
                ->setMtoValorVenta($mtoBase)
                ->setMtoPrecioUnitario($precioUnitarioConIGV); // Precio CON IGV (precio de venta)

            $detalles[] = $item;
        }
        
        $mtoOperGravadas = round($mtoOperGravadas, 2);
        $mtoIGV = round($mtoIGV, 2);
        
        // Calcular el total con impuestos incluidos (debe ser igual a mtoOperGravadas + mtoIGV)
        // Esto es crítico: TaxInclusiveAmount debe ser exactamente igual a la suma de base + IGV
        $mtoImpVenta = round($mtoOperGravadas + $mtoIGV, 2);

        // Validación final antes de crear el Invoice: el correlativo DEBE tener 8 dígitos
        if (strlen($correlativo) !== 8) {
            Log::error('Correlativo no tiene 8 dígitos antes de crear Invoice', [
                'pedido_id' => $pedido->id,
                'correlativo' => $correlativo,
                'longitud' => strlen($correlativo),
                'serie' => $serie,
            ]);
            throw new Exception("El correlativo debe tener exactamente 8 dígitos antes de enviar a SUNAT. Valor: '{$correlativo}' (longitud: " . strlen($correlativo) . ")");
        }
        
        // Log final antes de enviar a Greenter
        Log::info('Creando Invoice de boleta con correlativo formateado', [
            'pedido_id' => $pedido->id,
            'serie' => $serie,
            'correlativo' => $correlativo,
            'longitud_correlativo' => strlen($correlativo),
            'id_completo' => $serie . '-' . $correlativo,
        ]);
        
        // Crear boleta (tipoDoc = '03')
        $invoice = (new Invoice())
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101')
            ->setTipoDoc('03') // Boleta de Venta - Catalog. 01
            ->setSerie($serie)
            ->setCorrelativo($correlativo)
            ->setFechaEmision(now()->setTimezone(new \DateTimeZone('-05:00')))
            ->setFormaPago(new FormaPagoContado())
            ->setTipoMoneda('PEN')
            ->setCompany($company)
            ->setClient($client)
            ->setMtoOperGravadas($mtoOperGravadas)
            ->setMtoIGV($mtoIGV)
            ->setTotalImpuestos($mtoIGV)
            ->setValorVenta($mtoOperGravadas)
            ->setSubTotal($mtoImpVenta) // SubTotal debe ser igual a mtoImpVenta
            ->setMtoImpVenta($mtoImpVenta); // TaxInclusiveAmount = base + IGV

        $invoice->setDetails($detalles);

        // Agregar leyenda con monto en letras (usar el mtoImpVenta calculado)
        $montoEnLetras = $this->numeroALetras($mtoImpVenta);
        $legend = (new Legend())
            ->setCode('1000')
            ->setValue("SON {$montoEnLetras} SOLES");
        
        $invoice->setLegends([$legend]);

        return $invoice;
    }

    /**
     * Crea el objeto Invoice de Greenter a partir de la factura
     */
    private function crearFacturaElectronica(
        Factura $factura,
        Pedido $pedido,
        Cliente $cliente,
        array $configuracion
    ): Invoice {
        // Parsear serie y correlativo del número de factura
        // Formato esperado: F001-1 (serie-correlativo) o solo número: 00000001
        $numeroFactura = $factura->numero_factura;
        
        // Verificar si tiene formato SERIE-CORRELATIVO
        if (strpos($numeroFactura, '-') !== false) {
            $partes = explode('-', $numeroFactura, 2);
            $serie = trim($partes[0] ?? '');
            $correlativo = trim($partes[1] ?? '');
            
            // Validar que la serie tenga 4 caracteres (SUNAT requiere 4)
            if (strlen($serie) !== 4) {
                $serie = str_pad($serie, 4, '0', STR_PAD_LEFT);
            }
        } else {
            // Si solo es un número, usar serie por defecto y el número como correlativo
            $serie = 'F001'; // Serie por defecto para facturas
            $correlativo = ltrim($numeroFactura, '0'); // Quitar ceros a la izquierda
            if (empty($correlativo)) {
                $correlativo = '1';
            }
        }
        
        // Asegurar que el correlativo sea numérico y tenga máximo 8 dígitos
        $correlativo = (string) intval($correlativo);
        
        // Validar formato final
        if (strlen($serie) !== 4) {
            throw new Exception("La serie debe tener exactamente 4 caracteres. Valor: '{$serie}'");
        }
        
        if (strlen($correlativo) > 8) {
            throw new Exception("El correlativo no puede tener más de 8 dígitos. Valor: '{$correlativo}'");
        }

        // Cliente
        // Para FACTURAS en Perú, SUNAT requiere que el receptor tenga RUC (6)
        // Si el cliente tiene DNI, se debe usar el RUC genérico para consumidor final
        $tipoDoc = $cliente->tipo_documento;
        $numDoc = $cliente->numero_documento ?? '';
        
        // Limpiar número de documento (solo números)
        $numDocLimpio = preg_replace('/[^0-9]/', '', $numDoc);
        
        // Si no tiene tipo_documento, inferirlo del número
        if (empty($tipoDoc) && !empty($numDocLimpio)) {
            if (strlen($numDocLimpio) === 11) {
                $tipoDoc = '6'; // RUC
            } elseif (strlen($numDocLimpio) === 8) {
                $tipoDoc = '1'; // DNI
            } else {
                $tipoDoc = '6'; // Por defecto RUC
            }
        } elseif (empty($tipoDoc)) {
            $tipoDoc = '6'; // Por defecto RUC
        }
        
        // Para FACTURAS, siempre usar RUC (6)
        // Si el cliente tiene DNI u otro tipo, usar RUC genérico de consumidor final
        $tipoDocMapeado = $this->mapearTipoDocumento($tipoDoc);
        
        if ($tipoDocMapeado !== '6') {
            // Si no es RUC, usar RUC genérico para consumidor final
            $tipoDocMapeado = '6';
            $numDocLimpio = '00000000000'; // RUC genérico para consumidor final
            Log::info('Cliente con DNI en factura, usando RUC genérico', [
                'cliente_id' => $cliente->id,
                'tipo_original' => $tipoDoc,
            ]);
        }
        
        // Validar que el número de documento tenga 11 dígitos (RUC)
        if (strlen($numDocLimpio) !== 11) {
            // Si no tiene 11 dígitos, usar RUC genérico
            $numDocLimpio = '00000000000';
        }
        
        $client = (new Client())
            ->setTipoDoc($tipoDocMapeado)
            ->setNumDoc($numDocLimpio)
            ->setRznSocial($cliente->nombre_completo);

        // Dirección de la empresa
        // Código de local: debe ser 4 caracteres alfanuméricos (ej: 0000, 0001)
        // En modo pruebas, usar "0000" por defecto
        $codigoLocal = Configuracion::obtener('greenter_codigo_local', '0000');
        
        // Validar y limpiar el código de local
        $codigoLocal = strtoupper(trim($codigoLocal));
        // Remover guiones y caracteres especiales
        $codigoLocal = preg_replace('/[^A-Z0-9]/', '', $codigoLocal);
        
        // Si está vacío o no tiene 4 caracteres, usar "0000"
        if (empty($codigoLocal) || strlen($codigoLocal) !== 4) {
            if ($this->modoPruebas) {
                $codigoLocal = '0000'; // Código por defecto para pruebas
            } else {
                throw new Exception('El código de local debe tener exactamente 4 caracteres alfanuméricos. Valor actual: ' . Configuracion::obtener('greenter_codigo_local', ''));
            }
        }
        
        // Validar y preparar la dirección
        // SUNAT requiere que el campo AddressLine/Line (dirección) no esté vacío
        $direccion = trim($configuracion['direccion'] ?? '');
        
        // Si la dirección está vacía, usar un valor por defecto según el modo
        if (empty($direccion)) {
            if ($this->modoPruebas) {
                // En modo pruebas, usar dirección de prueba
                $direccion = 'CALLE PRUEBA 123';
                Log::warning('Dirección vacía, usando dirección de prueba', [
                    'factura_id' => $factura->id,
                ]);
            } else {
                // En producción, es obligatorio tener dirección
                throw new Exception('La dirección de la empresa es obligatoria para facturación electrónica. Configúrala en Configuración > Empresa > Dirección');
            }
        }
        
        // Validar que la dirección tenga al menos 5 caracteres (requisito mínimo de SUNAT)
        if (strlen($direccion) < 5) {
            if ($this->modoPruebas) {
                $direccion = 'CALLE PRUEBA 123';
                Log::warning('Dirección muy corta, usando dirección de prueba', [
                    'factura_id' => $factura->id,
                    'direccion_original' => $direccion,
                ]);
            } else {
                throw new Exception('La dirección debe tener al menos 5 caracteres. Valor actual: "' . $direccion . '"');
            }
        }
        
        // Limpiar la dirección (remover caracteres especiales problemáticos)
        // Mantener letras, números, espacios, guiones, puntos y comas
        $direccion = preg_replace('/[^\p{L}\p{N}\s\-\.,]/u', '', $direccion);
        $direccion = preg_replace('/\s+/', ' ', $direccion); // Normalizar espacios múltiples
        $direccion = trim($direccion);
        
        // Asegurar que no quede vacía después de limpiar
        if (empty($direccion)) {
            if ($this->modoPruebas) {
                $direccion = 'CALLE PRUEBA 123';
            } else {
                throw new Exception('La dirección no puede estar vacía después de la validación');
            }
        }
        
        $address = (new Address())
            ->setUbigueo(Configuracion::obtener('greenter_ubigeo', '150101'))
            ->setDepartamento(Configuracion::obtener('greenter_departamento', 'LIMA'))
            ->setProvincia(Configuracion::obtener('greenter_provincia', 'LIMA'))
            ->setDistrito(Configuracion::obtener('greenter_distrito', 'LIMA'))
            ->setUrbanizacion(Configuracion::obtener('greenter_urbanizacion', '-'))
            ->setDireccion($direccion)
            ->setCodLocal($codigoLocal);
        
        // Log para debugging
        Log::info('Dirección configurada para factura electrónica', [
            'factura_id' => $factura->id,
            'direccion' => $direccion,
            'ubigeo' => Configuracion::obtener('greenter_ubigeo', '150101'),
            'departamento' => Configuracion::obtener('greenter_departamento', 'LIMA'),
            'provincia' => Configuracion::obtener('greenter_provincia', 'LIMA'),
            'distrito' => Configuracion::obtener('greenter_distrito', 'LIMA'),
        ]);

        // Empresa emisora
        // Usar greenter_ruc si está configurado, sino usar el RUC general
        $rucEmpresa = Configuracion::obtener('greenter_ruc', '');
        if (empty($rucEmpresa)) {
            $rucEmpresa = $configuracion['ruc'];
        }
        
        if (empty($rucEmpresa)) {
            throw new Exception('El RUC de la empresa no está configurado. Configúralo en Configuración > Facturación Electrónica');
        }
        
        $company = (new Company())
            ->setRuc($rucEmpresa)
            ->setRazonSocial($configuracion['nombre_empresa'])
            ->setNombreComercial(Configuracion::obtener('greenter_nombre_comercial', $configuracion['nombre_empresa']))
            ->setAddress($address);

        // Crear detalles de la factura
        // En Perú, el IGV es 18% (tasa vigente según SUNAT)
        // Asegurar que todos los ítems usen la misma tasa
        $porcentajeIGV = (float) Configuracion::obtener('porcentaje_impuesto', 18.00); // IGV configurado (18% por defecto SUNAT)
        
        $detalles = [];
        $mtoOperGravadas = 0;
        $mtoIGV = 0;

        foreach ($pedido->detalles as $detalle) {
            // IMPORTANTE: El precio que ingresa el usuario ya incluye IGV (precio final de venta)
            // Necesitamos hacer el cálculo inverso: dividir entre 1.18 para obtener el valor sin IGV
            $precioUnitarioConIGV = (float) ($detalle->precio_unitario ?? ($detalle->subtotal / $detalle->cantidad));
            
            // Cálculo inverso: dividir entre 1.18 para obtener el valor unitario SIN IGV
            $valorUnitarioSinIGV = (float) round($precioUnitarioConIGV / (1 + $porcentajeIGV / 100), 2);
            
            // Calcular base imponible (sin IGV) por ítem
            $mtoBaseItem = (float) round($valorUnitarioSinIGV * $detalle->cantidad, 2);
            
            // Aplicar descuento si existe
            $descuentoItem = (float) ($detalle->descuento ?? 0);
            $mtoBase = $mtoBaseItem - $descuentoItem;
            
            // Calcular IGV sobre la base con descuento
            $igvDetalle = (float) round($mtoBase * ($porcentajeIGV / 100), 2);
            
            $mtoOperGravadas += $mtoBase;
            $mtoIGV += $igvDetalle;

            $item = (new SaleDetail())
                ->setCodProducto($detalle->producto->codigo ?? (string) $detalle->producto_id)
                ->setUnidad('NIU') // Unidad - Catalog. 03
                ->setCantidad($detalle->cantidad)
                ->setMtoValorUnitario($valorUnitarioSinIGV) // Valor SIN IGV (cálculo inverso)
                ->setDescripcion($detalle->producto->nombre)
                ->setMtoBaseIgv($mtoBase)
                ->setPorcentajeIgv($porcentajeIGV) // Siempre 18% para IGV en Perú
                ->setIgv($igvDetalle)
                ->setTipAfeIgv('10') // Gravado Op. Onerosa - Catalog. 07
                ->setTotalImpuestos($igvDetalle)
                ->setMtoValorVenta($mtoBase)
                ->setMtoPrecioUnitario($precioUnitarioConIGV); // Precio CON IGV (precio de venta)

            $detalles[] = $item;
        }
        
        // Redondear totales para evitar problemas de precisión
        $mtoOperGravadas = round($mtoOperGravadas, 2);
        $mtoIGV = round($mtoIGV, 2);
        
        // Calcular el total con impuestos incluidos (debe ser igual a mtoOperGravadas + mtoIGV)
        // Esto es crítico: TaxInclusiveAmount debe ser exactamente igual a la suma de base + IGV
        $mtoImpVenta = round($mtoOperGravadas + $mtoIGV, 2);

        // Crear factura
        $invoice = (new Invoice())
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101') // Venta - Catalog. 51
            ->setTipoDoc('01') // Factura - Catalog. 01
            ->setSerie($serie)
            ->setCorrelativo($correlativo)
            ->setFechaEmision($factura->fecha_emision->setTimezone(new \DateTimeZone('-05:00')))
            ->setFormaPago(new FormaPagoContado())
            ->setTipoMoneda('PEN')
            ->setCompany($company)
            ->setClient($client)
            ->setMtoOperGravadas($mtoOperGravadas)
            ->setMtoIGV($mtoIGV)
            ->setTotalImpuestos($mtoIGV)
            ->setValorVenta($mtoOperGravadas)
            ->setSubTotal($mtoImpVenta) // SubTotal debe ser igual a mtoImpVenta
            ->setMtoImpVenta($mtoImpVenta); // TaxInclusiveAmount = base + IGV

        // Agregar detalles
        $invoice->setDetails($detalles);

        // Agregar leyenda con monto en letras (usar el mtoImpVenta calculado)
        $montoEnLetras = $this->numeroALetras($mtoImpVenta);
        $legend = (new Legend())
            ->setCode('1000')
            ->setValue("SON {$montoEnLetras} SOLES");
        
        $invoice->setLegends([$legend]);

        return $invoice;
    }

    /**
     * Mapea el tipo de documento del cliente al código de SUNAT (Catálogo 06)
     * 
     * Códigos válidos según SUNAT:
     * 0 - Doc. Trib. No Dom. Sin RUC
     * 1 - DNI
     * 4 - Carnet de Extranjería
     * 6 - RUC
     * 7 - Pasaporte
     * A - Cédula Diplomática de Identidad
     * B - Documento de Identidad de Extranjero
     * C - Permiso Temporal de Permanencia
     * D - Carné de Identidad
     * E - Sin Documento
     */
    private function mapearTipoDocumento(?string $tipo): string
    {
        $tipoLimpio = strtoupper(trim($tipo ?? ''));
        
        return match($tipoLimpio) {
            'DNI', '1' => '1', // DNI
            'CE', '4', 'CARNÉ EXTRANJERÍA', 'CARNET EXTRANJERIA' => '4', // Carnet de Extranjería
            'PASAPORTE', '7', 'PASSPORT' => '7', // Pasaporte
            'RUC', '6' => '6', // RUC
            '0' => '0', // Doc. Trib. No Dom. Sin RUC
            'A' => 'A', // Cédula Diplomática
            'B' => 'B', // Documento de Identidad de Extranjero
            'C' => 'C', // Permiso Temporal
            'D' => 'D', // Carné de Identidad
            'E' => 'E', // Sin Documento
            default => '6', // RUC por defecto para facturas
        };
    }

    /**
     * Genera código QR para la factura (simplificado)
     */
    /**
     * Extrae el CUFE del XML firmado
     */
    private function extraerCUFE(string $xmlContent): ?string
    {
        try {
            $xml = simplexml_load_string($xmlContent);
            if ($xml === false) {
                return null;
            }

            // Registrar namespaces
            $xml->registerXPathNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
            $xml->registerXPathNamespace('ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');
            
            // Buscar el CUFE en el XML
            // El CUFE puede estar en diferentes ubicaciones según la versión
            $cufeNodes = $xml->xpath('//cbc:ID[@schemeID="CUFE"]');
            if (empty($cufeNodes)) {
                // Intentar otra ubicación común
                $cufeNodes = $xml->xpath('//ext:ExtensionContent/cbc:ID[@schemeID="CUFE"]');
            }
            if (empty($cufeNodes)) {
                // Buscar en ExtensionContent
                $extensions = $xml->xpath('//ext:ExtensionContent');
                foreach ($extensions as $ext) {
                    $ids = $ext->xpath('.//cbc:ID[@schemeID="CUFE"]');
                    if (!empty($ids)) {
                        $cufeNodes = $ids;
                        break;
                    }
                }
            }

            if (!empty($cufeNodes) && isset($cufeNodes[0])) {
                return (string) $cufeNodes[0];
            }

            // Si no se encuentra, intentar buscar cualquier ID con schemeID que contenga "CUFE"
            $allIds = $xml->xpath('//cbc:ID');
            foreach ($allIds as $id) {
                $schemeId = (string) $id['schemeID'];
                if (stripos($schemeId, 'CUFE') !== false) {
                    return (string) $id;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::warning('Error al extraer CUFE del XML', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Genera el código QR para la factura electrónica
     * 
     * El QR debe contener:
     * - RUC del emisor
     * - Tipo de comprobante (01 = Factura)
     * - Serie
     * - Correlativo
     * - Monto total
     * - IGV
     * - Fecha de emisión
     * - CUFE (si está disponible)
     */
    private function generarCodigoQR(Invoice $invoice, $cdr, ?string $cufe, array $configuracion): ?string
    {
        try {
            // Construir la cadena para el QR según formato SUNAT
            // Formato: RUC|TipoDoc|Serie|Correlativo|MontoTotal|IGV|FechaEmision|TipoDocCliente|NumDocCliente|HashCode
            $ruc = $configuracion['ruc'] ?? '';
            $tipoDoc = $invoice->getTipoDoc(); // 01 = Factura, 03 = Boleta
            $serie = $invoice->getSerie();
            $correlativo = $invoice->getCorrelativo();
            $montoTotal = number_format($invoice->getMtoImpVenta(), 2, '.', '');
            $igv = number_format($invoice->getMtoIGV(), 2, '.', '');
            $fechaEmision = $invoice->getFechaEmision()->format('Y-m-d');
            $tipoDocCliente = $invoice->getClient()->getTipoDoc();
            $numDocCliente = $invoice->getClient()->getNumDoc();
            
            // HashCode (puede ser el CUFE o un hash)
            // Si no hay CUFE, intentar generar un hash temporal o usar cadena vacía
            $hashCode = $cufe ?? '';
            
            // Si no hay CUFE, intentar extraerlo del nombre del archivo XML o generar uno temporal
            if (empty($hashCode)) {
                // Intentar generar un hash basado en los datos del comprobante
                $hashCode = hash('sha256', implode('|', [
                    $ruc,
                    $tipoDoc,
                    $serie,
                    $correlativo,
                    $montoTotal,
                    $fechaEmision
                ]));
                // Tomar solo los primeros 32 caracteres para que sea similar a un CUFE
                $hashCode = strtoupper(substr($hashCode, 0, 32));
            }
            
            // Construir cadena QR
            $qrString = implode('|', [
                $ruc,
                $tipoDoc,
                $serie,
                $correlativo,
                $montoTotal,
                $igv,
                $fechaEmision,
                $tipoDocCliente,
                $numDocCliente,
                $hashCode
            ]);

            Log::info('Generando QR code', [
                'qr_string' => $qrString,
                'tiene_cufe' => !empty($cufe),
            ]);

            // Generar QR code usando SimpleSoftwareIO/simple-qrcode
            // Usar SVG directamente ya que no requiere extensiones de imagen (imagick/gd)
            try {
                // SVG es la mejor opción ya que no requiere extensiones de imagen
                // y funciona perfectamente en navegadores e impresión
                $qrSvg = QrCode::format('svg')
                    ->size(200)
                    ->errorCorrection('H') // Alto nivel de corrección de errores
                    ->generate($qrString);
                
                // Convertir a base64 para almacenar
                $qrBase64 = base64_encode($qrSvg);
                
                Log::info('QR code generado exitosamente (SVG)', [
                    'tamaño_base64' => strlen($qrBase64),
                ]);
                
                return $qrBase64;
            } catch (\Exception $e) {
                Log::error('Error al generar imagen QR', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Error al generar código QR', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return null;
        }
    }

    /**
     * Genera solo el QR code para una factura existente sin re-enviar a SUNAT
     * Útil para facturas que ya fueron emitidas pero no tienen QR
     */
    public function generarQRParaFactura(Factura $factura): ?string
    {
        try {
            $pedido = $factura->pedido;
            if (!$pedido) {
                Log::warning('No se puede generar QR: la factura no tiene pedido asociado', [
                    'factura_id' => $factura->id,
                ]);
                return null;
            }

            $pedido->load('detalles.producto', 'cliente');
            $cliente = $pedido->cliente;
            
            if (!$cliente) {
                $cliente = (object) [
                    'id' => null,
                    'nombre_completo' => 'CONSUMIDOR FINAL',
                    'tipo_documento' => '6', // RUC para facturas
                    'numero_documento' => '00000000000',
                ];
            }

            $configuracion = $this->obtenerDatosEmpresa();
            
            // Crear objeto Invoice básico con los datos de la factura
            $invoice = $this->crearFacturaElectronica($factura, $pedido, $cliente, $configuracion);
            
            // Obtener CUFE si existe
            $cufe = $factura->cufe;
            
            // Generar QR
            $qrCode = $this->generarCodigoQR($invoice, null, $cufe, $configuracion);
            
            return $qrCode;
        } catch (\Exception $e) {
            Log::error('Error al generar QR para factura existente', [
                'factura_id' => $factura->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return null;
        }
    }

    /**
     * Convierte un número a letras (simplificado)
     */
    public function numeroALetras(float $numero): string
    {
        $entero = (int) floor($numero);
        $decimal = (int) round(($numero - $entero) * 100);
        
        // Convertir la parte entera a letras
        $enteroLetras = $this->convertirNumeroATexto($entero);
        
        // Siempre mostrar el formato CON XX/100 (00 si es redondo, o el valor de los centavos)
        $decimalFormateado = str_pad($decimal, 2, '0', STR_PAD_LEFT);
        return "{$enteroLetras} CON {$decimalFormateado}/100";
    }

    /**
     * Convierte un número entero a texto en español
     */
    private function convertirNumeroATexto(int $numero): string
    {
        if ($numero == 0) {
            return 'CERO';
        }

        $unidades = ['', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
        $decenas = ['', 'DIEZ', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
        $decenasEspeciales = ['', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
        $centenas = ['', 'CIEN', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

        if ($numero < 10) {
            return $unidades[$numero];
        }

        if ($numero < 20) {
            return $decenasEspeciales[$numero - 10];
        }

        if ($numero < 100) {
            $decena = (int) ($numero / 10);
            $unidad = $numero % 10;
            
            if ($unidad == 0) {
                return $decenas[$decena];
            }
            
            if ($decena == 2) {
                return 'VEINTI' . $unidades[$unidad];
            }
            
            return $decenas[$decena] . ($unidad > 0 ? ' Y ' . $unidades[$unidad] : '');
        }

        if ($numero < 1000) {
            $centena = (int) ($numero / 100);
            $resto = $numero % 100;
            
            if ($centena == 1 && $resto == 0) {
                return 'CIEN';
            }
            
            if ($centena == 1) {
                $texto = 'CIENTO';
            } else {
                $texto = $centenas[$centena];
            }
            
            if ($resto > 0) {
                $texto .= ' ' . $this->convertirNumeroATexto($resto);
            }
            
            return $texto;
        }

        if ($numero < 1000000) {
            $millar = (int) ($numero / 1000);
            $resto = $numero % 1000;
            
            if ($millar == 1) {
                $texto = 'MIL';
            } else {
                $texto = $this->convertirNumeroATexto($millar) . ' MIL';
            }
            
            if ($resto > 0) {
                $texto .= ' ' . $this->convertirNumeroATexto($resto);
            }
            
            return $texto;
        }

        if ($numero < 1000000000) {
            $millon = (int) ($numero / 1000000);
            $resto = $numero % 1000000;
            
            if ($millon == 1) {
                $texto = 'UN MILLÓN';
            } else {
                $texto = $this->convertirNumeroATexto($millon) . ' MILLONES';
            }
            
            if ($resto > 0) {
                $texto .= ' ' . $this->convertirNumeroATexto($resto);
            }
            
            return $texto;
        }

        // Para números muy grandes, devolver el número como está
        return (string) $numero;
    }

    /**
     * Obtiene los datos de la empresa desde la configuración
     */
    private function obtenerDatosEmpresa(): array
    {
        // Usar greenter_ruc si está configurado, sino usar el RUC general
        $ruc = Configuracion::obtener('greenter_ruc', '');
        if (empty($ruc)) {
            $ruc = Configuracion::obtener('ruc', '');
        }
        // En modo pruebas, si no hay RUC configurado, usar el de prueba
        if (empty($ruc) && $this->modoPruebas) {
            $ruc = '20000000001';
        }
        
        return [
            'nombre_empresa' => Configuracion::obtener('nombre_empresa', ''),
            'ruc' => $ruc,
            'direccion' => Configuracion::obtener('direccion', ''),
            'telefono' => Configuracion::obtener('telefono', ''),
            'email' => Configuracion::obtener('email', ''),
            'porcentaje_impuesto' => Configuracion::obtener('porcentaje_impuesto', 19),
        ];
    }

    /**
     * Verifica si la facturación electrónica está configurada y habilitada
     */
    public function estaHabilitado(): bool
    {
        return $this->habilitado 
            && !empty($this->rutaCertificado) 
            && !empty($this->ruc) 
            && !empty($this->usuarioSol) 
            && !empty($this->claveSol);
    }
}


<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ComandaGenerada
{
    use Dispatchable, SerializesModels;

    public readonly string $eventKey;

    /**
     * @param array<int, array<string, mixed>> $comandasCreadas
     */
    public function __construct(
        public Pedido $pedido,
        public array $comandasCreadas,
        public string $mensajeComandas,
        public ?int $emisorId = null,
        ?string $eventKey = null
    ) {
        $this->eventKey = $eventKey ?? self::construirEventKey($pedido, $comandasCreadas);
    }

    /**
     * Construye una clave determinista basada en el pedido y los identificadores de comandas
     * creadas para garantizar entregas estrictamente idempotentes.
     *
     * @param array<int, array<string, mixed>> $comandasCreadas
     */
    public static function construirEventKey(Pedido $pedido, array $comandasCreadas): string
    {
        $firmas = array_map(function (array $comanda): string {
            $id = $comanda['id'] ?? $comanda['numero'] ?? '0';
            $tipo = $comanda['tipo'] ?? 'venta';

            return "{$tipo}:{$id}";
        }, $comandasCreadas);

        sort($firmas);

        if (empty($firmas)) {
            $ts = $pedido->completado_at?->timestamp
                ?? $pedido->enviado_a_cocina_at?->timestamp
                ?? $pedido->updated_at?->timestamp
                ?? 0;

            return "comanda_generada:pedido:{$pedido->id}:directa:{$ts}";
        }

        return "comanda_generada:pedido:{$pedido->id}:" . implode(',', $firmas);
    }
}

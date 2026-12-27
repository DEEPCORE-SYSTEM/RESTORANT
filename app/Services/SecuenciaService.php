<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Generador atómico de correlativos (facturas, comandas, etc.) seguro ante concurrencia.
 */
class SecuenciaService
{
    private const TABLE = 'secuencias';

    public function siguiente(string $clave, callable $seedMaximo): int
    {
        if (Schema::hasTable(self::TABLE)) {
            return DB::transaction(function () use ($clave, $seedMaximo): int {
                $now = now();

                DB::table(self::TABLE)->insertOrIgnore([
                    'clave' => $clave,
                    'ultimo_valor' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $row = DB::table(self::TABLE)
                    ->where('clave', $clave)
                    ->lockForUpdate()
                    ->first();

                $actual = (int) ($row?->ultimo_valor ?? 0);
                if ($actual === 0) {
                    $actual = max(0, (int) $seedMaximo());
                }

                $siguiente = $actual + 1;

                DB::table(self::TABLE)
                    ->where('id', $row->id)
                    ->update([
                        'ultimo_valor' => $siguiente,
                        'updated_at' => $now,
                    ]);

                return $siguiente;
            }, 5);
        }

        return Cache::lock('secuencia:' . $clave, 15)->block(10, function () use ($seedMaximo): int {
            return max(0, (int) $seedMaximo()) + 1;
        });
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class GeofenceService
{
    /**
     * Validar si un punto está dentro del perímetro
     */
    public function validarPunto(
        int $perimetroId,
        float $lat,
        float $lng,
        float $accuracy = 999
    ): array {

        $precisionOk = $accuracy <= 20;

        $dentro = DB::table('perimetros')
            ->where('id', $perimetroId)
            ->whereRaw("
                ST_Contains(
                    geocerca,
                    ST_SetSRID(
                        ST_MakePoint(?, ?),
                        4326
                    )
                )
            ", [$lng, $lat])
            ->exists();

        return [
            'dentro'       => $dentro && $precisionOk,
            'precision_ok' => $precisionOk,
        ];
    }

    /**
     * Solo validar geometría
     */
    public function contienePunto(
        int $perimetroId,
        float $lat,
        float $lng
    ): bool {

        return DB::table('perimetros')
            ->where('id', $perimetroId)
            ->whereRaw("
                ST_Contains(
                    geocerca,
                    ST_SetSRID(
                        ST_MakePoint(?, ?),
                        4326
                    )
                )
            ", [$lng, $lat])
            ->exists();
    }
}

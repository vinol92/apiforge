<?php

namespace App\Models\contracts\guarantees;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class GuaranteeAGP extends Model
{
    protected $connection = 'informegarantias';
    protected $table = 'garantias';
    public $timestamps = false;

    //---------------------------------- STOPSALES 2.0 ----------------------------------
    // Obtener garantias para de hoteles por origen y id
    public static function fetchGuaranteesByOriginAndBuildingId(string $origin, int|string $idBuilding): array
    {
        $columna = $origin === 'backnet' ? 'edificiosBacknet' : 'edificiosAS400';

        return DB::connection('informegarantias')->table('garantias')
            ->where('temporada', 2025)
            ->where('activa', 1)
            ->where('importe', '>', 0)
            ->whereRaw("FIND_IN_SET(?, $columna)", [$idBuilding])
            ->get()
            ->toArray();
    }
}

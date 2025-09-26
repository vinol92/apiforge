<?php

namespace App\Models\regimes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RegimeBacknet extends Model
{
    protected $connection = 'odbc';
    protected $regimeMapTable;

    public function __construct()
    {
        parent::__construct();
        $this->regimeMapTable = env('DB2_REGIME_MAP_TABLE', 'SIDE_INT.MAP_REG');
    }
    //---------------------------------- INTEGRACIONES ----------------------------------
    public function mapRegimesToBacknet(int $agencyCode, string $agencyRegimeCode, string $sidetoursRegimeCode, int $sidetoursBuildingCode = 0, string $systemHub = 'B', int $userId): bool
    {
        // Inserción usando Eloquent
        $insert = DB::connection('odbc')->table(env('DB2_REGIME_MAP_TABLE', 'SIDE_INT.MAP_REG'))
            ->insert([
                'TPTTO' => $agencyCode,
                'TPEDI_BCK' => $sidetoursBuildingCode,
                'TPREGL' => $agencyRegimeCode,
                'TPEDIS' => $sidetoursRegimeCode,
                'TPSISTEMA' => $systemHub,
                'ID_USUARIO' => $userId,
                'TIMESTAMP' => now()->toDateTimeString(),
            ]);

        // Retornamos true si la inserción fue exitosa, de lo contrario false
        return $insert;
    }
    //-----------------------------------------------------------------------------------
}

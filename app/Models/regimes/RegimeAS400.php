<?php

namespace App\Models\regimes;

use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RegimeAS400 extends Model
{
    use FormatTrait;
    protected $connection = 'odbc';
    protected $regimeMapTable;
    protected $reservationTable;

    public function __construct()
    {
        parent::__construct();
        $this->regimeMapTable = env('DB2_REGIME_MAP_TABLE', 'SIDE_INT.MAP_REG');
        $this->reservationTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
    }

    //-----------------------------------------------------------------------------------

    public function mapOnReservations()
    {
        $mappedRegimes = 0;

        $unmappeds = $this->from($this->regimeMapTable)
            ->select('TPTTO as agency_code', 'TPEDI as sidetours_building_code', 'TPREGL as agency_regime_code', 'TPEDIS as sidetours_regime_code')
            ->where('TPAB', '<>', 'B')
            ->groupBy('TPTTO', 'TPEDI', 'TPREGL', 'TPEDIS')
            ->orderBy('TPEDI')
            ->get();

        foreach ($unmappeds as $unmapped) {
            if ($unmapped->sidetours_building_code != 0) {
                $mappedRegimes += $this->from($this->reservationTable)
                    ->where('GHTTOO', $unmapped->agency_code)
                    ->where('GHREGG', $unmapped->agency_regime_code)
                    ->where('GHREGI', '!=', $unmapped->sidetours_regime_code)
                    ->where('GHEDI', $unmapped->sidetours_building_code)
                    ->where('GHFPROC', '')
                    ->update(['GHREGI' => $unmapped->sidetours_regime_code]);
            }
        }

        return response()->json($this->prepareArrayForJson(['success' => true, 'mapped' => $mappedRegimes]), 200, ['Content-Type' => 'application/json;charset=UTF-8'], JSON_UNESCAPED_UNICODE);
    }

    public function unmapOnReservations()
    {
        $unmappedRegimes = 0;
        $mappeds = $this->from($this->reservationTable)
            ->select('GHTTOO as agency_code', 'GHEDI as sidetours_building_code', 'GHREGG as agency_regime_code')
            ->where('GHAB', '<>', 'B')
            ->groupBy('GHTTOO', 'GHEDI', 'GHREGG')
            ->orderBy('GHTTOO', 'GHEDI', 'GHREGG')
            ->get();

        foreach ($mappeds as $mapped) {
            // Verificar si existe el mapeo correspondiente en MAP_REG
            $mapRecord = $this->from($this->regimeMapTable)
                ->where('TPAB', '<>', 'B')
                ->where('TPTTO', $mapped->agency_code)
                ->where(function ($query) use ($mapped) {
                    $query->where('TPEDI', $mapped->sidetours_building_code)
                        ->orWhere('TPEDI', 0);
                })
                ->where('TPREGL', $mapped->agency_regime_code)
                ->exists();

            if ($mapRecord) {
                continue;
            }

            // Realizar la actualización para desmapear el régimen
            $update = $this->from($this->reservationTable)
                ->where('GHTTOO', $mapped->agency_code)
                ->where('GHREGG', $mapped->agency_regime_code)
                ->where('GHEDI', $mapped->sidetours_building_code)
                ->where('GHREGI', '!=', '')
                ->where('GHFPROC', '')
                ->update(['GHREGI' => '']);

            if ($update) {
                $unmappedRegimes++;
            }
        }

        return response()->json($this->prepareArrayForJson(['success' => true, 'mapped' => $unmappedRegimes]), 200, ['Content-Type' => 'application/json;charset=UTF-8'], JSON_UNESCAPED_UNICODE);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    public function mapRegimesToAS400(string $agencyCode, string $agencyRegimeCode, string $sidetoursRegimeCode, int $sidetoursBuildingCode = 0, string $systemHub = 'A', int $userId): bool
    {
        $inserted = DB::connection('odbc_escritura')->table(env('DB2_REGIME_MAP_TABLE', 'SIDE_INT.MAP_REG'))
            ->insert([
                'TPTTO' => $agencyCode,
                'TPREGL' => $agencyRegimeCode,
                'TPEDIS' => $sidetoursRegimeCode,
                'TPEDI' => $sidetoursBuildingCode,
                'TPSISTEMA' => $systemHub,
                'ID_USUARIO' => $userId,
                'TIMESTAMP' => now()->toDateTimeString(),
            ]);

        return $inserted;
    }

    public function unmapRegimesFromAS400(int $agencyCode, string $agencyRegimeCode, string $sidetoursRegimeCode, int $sidetoursBuildingCode, string $systemHub = 'AS400'): bool
    {
        $query = DB::connection('odbc')->table(env('DB2_REGIME_MAP_TABLE', 'SIDE_INT.MAP_REG'))
            ->where('TPTTO', $agencyCode)
            ->where('TPREGL', $agencyRegimeCode)
            ->where('TPEDIS', $sidetoursRegimeCode);

        // Selección de la columna correcta dependiendo del valor de $systemHub
        if ($systemHub === 'AS400' || $systemHub === 'A') {
            // Para 'AS400' o 'A', usamos 'TPEDI'
            $query->where('TPEDI', $sidetoursBuildingCode);
        } else {
            // Para 'BACKNET' o 'B', usamos 'TPEDI_BCK'
            $query->where('TPEDI_BCK', $sidetoursBuildingCode);
        }
        // Eliminar el mapeo y devolver true si afectó registros
        return $query->delete() > 0;
    }
}

<?php

namespace App\Models\regimes;

use App\Models\offices\Office;
use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\select;

class RegimeGroup extends Model
{
    use FormatTrait;

    protected $connection = 'odbc';
    protected $regimeMapTable;
    protected $reservationTable;
    protected $agenciesTable = '197_agencies';
    protected $buildingsTable = ' 197_edificios';

    public function __construct()
    {
        parent::__construct();
        $this->regimeMapTable = env('DB2_REGIME_MAP_TABLE', 'SIDE_INT.MAP_REG');
        $this->reservationTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
    }
    public function getRegimes(): array
    {
        return $this->regimes;
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    // Obtener regímenes mapeados por agencia y edificio
    public function fetchMappedRegimes(int $agencyId = 0, int $buildingId = null, string $systemHub = 'A')
    {
        $l_regimenes = [
            'E' => 'Sólo Alojamiento',
            'A' => 'Sólo Alojamiento',
            'D' => 'Alojamiento y Desayuno',
            'M' => 'Media Pensión',
            'C' => 'Pensión Completa',
            'T' => 'Todo Incluído'
        ];

        $sidetoursRegimes = $this->fetchSidetours();
        $systemHubLabel = $systemHub === 'A' ? 'AS400' : 'BACKNET';
        $defaultBuildingName = $systemHub === 'A' ? 'Todos' : null;

        // Construir consulta base
        $query = DB::connection('odbc')->table($this->regimeMapTable . ' as MAP')
            ->selectRaw("
                MAP.TIMESTAMP AS timestamp, 
                MAP.ID_USUARIO AS user, 
                '???' AS user_name, 
                '{$systemHubLabel}' AS system_hub, 
                CASE WHEN MAP.TPEDI = 0 THEN 0 ELSE MAP.TPEDI END AS sidetours_building_code, 
                CASE WHEN MAX(MAP.TPEDI) = 0 THEN '{$defaultBuildingName}' ELSE MAX(VI.H0NOM) END AS sidetours_building_name, 
                MAP.TPTTO AS agency_code, 
                MAX(VITO.T0DENTO1) AS agency_name, 
                MAP.TPREGL AS agency_regime_code, 
                MAX(REC.NOMREGIG) AS agency_regime_name, 
                MAX(MAP.TPEDIS) AS sidetours_regime_code, 
                'AAA' AS sidetours_regime_name, 
                MAX(VI.HNOFI) AS office, 
                CASE WHEN MAP.TPEDI = 0 THEN 'TODAS' ELSE MAX(VI.ZONA_ESTA) END AS office_name
            ")
            ->leftJoin('SIDE01F.VIEST_ZN23 as VI', 'VI.H0COD', '=', 'MAP.TPEDI')
            ->leftJoin('SIDE01F.VITO as VITO', 'VITO.T0CODTO', '=', 'MAP.TPTTO')
            ->leftJoin($this->reservationTable . ' as REC', function ($join) {
                $join->on('REC.GHTTOO', '=', 'MAP.TPTTO')
                    ->on('REC.GHEDI', '=', 'MAP.TPEDI')
                    ->on('REC.GHREGG', '=', 'MAP.TPREGL');
            })
            ->where('TPAB', '<>', 'B');

        if ($agencyId !== 0) {
            $query->where('MAP.TPTTO', $agencyId);
            if ($buildingId !== null) {
                $query->where('MAP.TPEDI', $buildingId);
            }
        }

        $query->groupBy('MAP.TPTTO', 'MAP.TPEDI', 'MAP.TPREGL', 'MAP.ID_USUARIO', 'MAP.TIMESTAMP');
        $results = $query->get();

        foreach ($results as $result) {

            // Obtener nombre del usuario
            $userResponse = DB::connection('usuarios')->table('usuarios')
                ->selectRaw("CONCAT(nombre, ', ', maquina_fichar) AS NOM")
                ->where('id', $result->user)
                ->first();

            $result->user_name = $userResponse ? $userResponse->NOM : 'N/D';

            // Asignar nombre del régimen de Sidetours
            if (array_key_exists($result->sidetours_regime_code, $l_regimenes)) {
                $result->sidetours_regime_name = $l_regimenes[$result->sidetours_regime_code];
            } else {
                $result->sidetours_regime_name = "Regímen " . $result->sidetours_regime_code;
            }

            // Mapear régimen con datos de Sidetours
            foreach ($sidetoursRegimes as $sidetoursRegime) {
                if ($result->sidetours_regime_code === $sidetoursRegime['sidetours_regime_code']) {
                    $result->sidetours_regime_name = $sidetoursRegime['sidetours_regime_name'];
                    // break; //detiene la iteración una vez encontrado el régimen correspondiente
                }
            }

            // Añadir detalles específicos si es BACKNET
            if ($systemHub === 'B' && $result->sidetours_building_code != 0) {
                $buildingDetails = DB::connection('backnet')->table($this->buildingsTable . 'as edif')
                    ->join('197_zonas as zona', 'zona.id_zona', '=', 'edif.id_zona')
                    ->join('197_destinos as dest', 'dest.id_destino', '=', 'zona.id_destino')
                    ->join('oficina_facturacion as ofic', 'ofic.id_oficina', '=', 'dest.oficina_fac')
                    ->select('edif.edificio_nom', 'ofic.id_oficina', 'ofic.oficina_code')
                    ->where('id_edificio', $result->sidetours_building_code)
                    ->first();

                if ($buildingDetails) {
                    $result->sidetours_building_name = $buildingDetails->edificio_nom;
                    $result->office = $buildingDetails->id_oficina;
                    $result->office_name = $buildingDetails->oficina_code;
                }
            }
            if ($systemHub === 'B' && $result->sidetours_agency_id != 0) {
                $agency = DB::connection('backnet')->table($this->agenciesTable)
                    ->select('agencia_nom')
                    ->where('id_agencia', $result->sidetours_agency_id)
                    ->first();

                $result->agency_name = $agency ? $agency->agencia_nom : null;
            }
        }

        return $this->prepareArrayForJson($results->toArray());
    }
    // Obtener regímenes de Sidetours
    public function fetchSidetoursRegimes()
    {
        $regimes = [
            ["sidetours_regime_code" => "E", "sidetours_regime_name" => "Solo alojamiento"],
            ["sidetours_regime_code" => "D", "sidetours_regime_name" => "Alojamiento y desayuno"],
            ["sidetours_regime_code" => "M", "sidetours_regime_name" => "Media pensión"],
            ["sidetours_regime_code" => "C", "sidetours_regime_name" => "Pensión completa"],
            ["sidetours_regime_code" => "T", "sidetours_regime_name" => "Todo incluído"],
        ];
        return $this->prepareArrayForJson($regimes);
    }
    //Obtener agencias con regímenes mapeados
    public function fetchAgenciesWithMappedRegimes()
    {

        // Consulta SQL principal para el sistema 'A'
        $agenciesAS400 = DB::connection('odbc')->table($this->regimeMapTable . ' AS MAPREG')
            ->selectRaw("
            MAPREG.TPTTO AS AGENCY_ID,
            TTOO.T0DENTO1 AS AGENCY_NAME,
            'AS400' AS SYSTEM,
            COUNT(MAPREG.TPTTO) AS AGENCY_ACCOMODS_MAPPED_COUNT,
            LISTAGG(DISTINCT MAPREG.TPEDI, ',') WITHIN GROUP (ORDER BY MAPREG.TPEDI) AS AGENCY_BUILDINGS_MAPPED_IDS
        ")
            ->join('SIDE01F.VITO as TTOO', 'TTOO.T0CODTO', '=', 'MAPREG.TPTTO')
            ->where('MAPREG.TPAB', '<>', 'B')
            ->where('MAPREG.TPSISTEMA', '=', 'A')
            ->groupBy('MAPREG.TPTTO', 'TTOO.T0DENTO1')
            ->get();

        // Consulta SQL para el sistema 'B'
        $agenciesBacknet = DB::connection('odbc')->table($this->regimeMapTable . ' AS MAPREG')
            ->selectRaw("
            MAPREG.TPTTO AS AGENCY_ID,
            'XXX' AS AGENCY_NAME,
            'BACKNET' AS SYSTEM,
            COUNT(MAPREG.TPTTO) AS AGENCY_ACCOMODS_MAPPED_COUNT,
            LISTAGG(DISTINCT MAPREG.TPEDI, ',') WITHIN GROUP (ORDER BY MAPREG.TPEDI) AS AGENCY_BUILDINGS_MAPPED_IDS
        ")
            ->where('MAPREG.TPAB', '<>', 'B')
            ->where('MAPREG.TPSISTEMA', '=', 'B')
            ->groupBy('MAPREG.TPTTO')
            ->get();

        // Combinar resultados
        $agenciesResponse = $agenciesAS400->merge($agenciesBacknet);
        $agenciesWithBuildings = [];


        foreach ($agenciesResponse as $agency) {
            if ($agency->agency_name == 'XXX') {
                // Obtener el nombre real de la agencia desde la tabla 197_agencies
                $agencyNameResult = DB::connection('backnet')
                    ->table('197_agencies')
                    ->select('agencia_nom')
                    ->where('id_agencia', $agency->agency_id)
                    ->limit(1)
                    ->first();

                // Asignar el nombre real si existe, o 'N/D' si no existe
                $agency->agency_name = $agencyNameResult->agencia_nom ?? 'N/D';
            }

            // Convertir el objeto a array y añadir al resultado final
            $agenciesWithBuildings[] = (array) $agency;
        }
        return $this->prepareArrayForJson($agenciesWithBuildings);
    }

    // Obtener regímenes no mapeados por oficina, agencia y edificio
    public function fetchUnmappedRegimes(int $office = -1, int $agencyId = 0, int $buildingId = 0): array
    {

        // Obtener el array de oficinas
        $ar_office = Office::getOfficeArray($office);
        // Obtener el array de oficinas backnet
        $ar_office_backnet = Office::getOfficeBacknetArray($office);

        // Consulta principal para el sistema 'A'
        $queryA = DB::connection('odbc')
            ->table($this->reservationTable . ' as A')
            ->selectRaw(
                "A.SISTEMA AS SYSTEM_HUB, VI.HNOFI AS OFFICE, ZONA_ESTA AS OFFICE_NAME, 
            VITO.T0CODTO AS AGENCY_CODE, MAX(VITO.T0DENTO1) AS AGENCY_NAME, 
            CASE WHEN MAX(VI.H0COD) IS NULL THEN 0 ELSE MAX(VI.H0COD) END AS SIDETOURS_BUILDING_CODE, 
            CASE WHEN MAX(VI.H0NOM) IS NULL THEN '-' ELSE MAX(VI.H0NOM) END AS SIDETOURS_BUILDING_NAME, 
            GHEDIG AS AGENCY_BUILDING_CODE, MAX(NOMEDIG) AS AGENCY_BUILDING_NAME, 
            GHREGG AS AGENCY_REGIME_CODE, MAX(NOMREGIG) AS AGENCY_REGIME_NAME"
            )
            ->leftJoin($this->regimeMapTable . ' as B', function ($join) {
                $join->on('A.GHTTOO', '=', 'B.TPTTO')
                    ->on('A.GHREGG', '=', 'B.TPREGL')
                    ->where('TPAB', '<>', 'B')
                    ->whereRaw('(TPEDI = 0 OR TPEDI = GHEDI)');
            })
            ->leftJoin('SIDE01F.VIEST_ZN23 as VI', 'VI.H0COD', '=', 'GHEDI')
            ->leftJoin('SIDE01F.VITO as VITO', 'VITO.T0CODTO', '=', 'GHTTOO')
            ->where('GHAB', '<>', 'B')
            ->where('GHFPROC', '=', '')
            ->where('GHHPROC', '=', '')
            ->where('SISTEMA', '=', 'A')
            ->whereNull('TPEDIS');

        if ($agencyId !== 0) {
            $queryA->where('GHTTOO', $agencyId);
            if ($buildingId !== 0) {
                $queryA->where('GHEDI', $buildingId);
            }
        }

        if ($ar_office[0] > 0) {
            $queryA->where(function ($query) use ($ar_office) {
                $query->whereIn('VI.HNOFI', $ar_office)
                    ->orWhereNull('VI.HNOFI');
            });
        }

        $queryA->groupByRaw('A.SISTEMA, HNOFI, ZONA_ESTA, VITO.T0CODTO, H0COD, GHEDIG, GHREGG')
            ->orderByRaw('VITO.T0CODTO, H0COD, GHEDIG, GHREGG');

        $regimesA = $queryA->get();

        // Consulta para el sistema 'B'
        $queryB = DB::connection('odbc')
            ->table($this->reservationTable . ' as A')
            ->selectRaw(
                "'' AS OFFICE, '' AS OFFICE_NAME, A.SISTEMA AS SYSTEM_HUB, 
            GHTTOO AS AGENCY_CODE, 'XXX' AS AGENCY_NAME, 
            CASE WHEN MAX(VI.H0COD) IS NULL THEN 0 ELSE MAX(VI.H0COD) END AS SIDETOURS_BUILDING_CODE, 
            '???' AS SIDETOURS_BUILDING_NAME, GHEDIG AS AGENCY_BUILDING_CODE, 
            MAX(NOMEDIG) AS AGENCY_BUILDING_NAME, GHREGG AS AGENCY_REGIME_CODE, 
            MAX(NOMREGIG) AS AGENCY_REGIME_NAME"
            )
            ->leftJoin($this->regimeMapTable  . ' as B', function ($join) {
                $join->on('A.GHTTOO', '=', 'B.TPTTO')
                    ->on('A.GHREGG', '=', 'B.TPREGL')
                    ->where('TPAB', '<>', 'B')
                    ->whereRaw('(TPEDI = 0 OR TPEDI_BCK = GHEDI_B)');
            })
            ->leftJoin('SIDE01F.VIEST_ZN23 as VI', 'VI.H0COD', '=', 'GHEDI_B')
            ->leftJoin('SIDE01F.VITO as VITO', 'VITO.T0CODTO', '=', 'GHTTOO')
            ->where('GHAB', '<>', 'B')
            ->where('SISTEMA', '=', 'B')
            ->where('VI.HNOFI', '>', 0)
            ->whereNull('TPEDIS');

        if ($agencyId !== 0) {
            $queryB->where('GHTTOO', $agencyId);
            if ($buildingId !== 0) {
                $queryB->where('GHEDI', $buildingId);
            }
        }

        $queryB->groupByRaw('A.SISTEMA, HNOFI, ZONA_ESTA, GHTTOO, H0COD, GHEDIG, GHREGG')
            ->orderByRaw('GHTTOO, H0COD, GHEDIG, GHREGG');

        $regimesB = $queryB->get();

        $regimes = $regimesA->merge($regimesB);

        $arResponse = [];

        foreach ($regimes as $agency) {
            if ($agency->agency_name == "XXX" || $agency->sidetours_building_name == '???') {
                $agencyBaknetResponse = DB::connection('backnet')
                    ->table('197_agencies')
                    ->select('agencia_nom')
                    ->where('id_agencia', $agency->agency_code)
                    ->first();

                if ($agencyBaknetResponse) {
                    $agency->agency_name = $agencyBaknetResponse->agencia_nom;
                }

                $agencyBaknetResponse = DB::connection('backnet')
                    ->table('197_edificios as edif')
                    ->join('197_zonas as zona', 'zona.id_zona', '=', 'edif.id_zona')
                    ->join('197_destinos as dest', 'dest.id_destino', '=', 'zona.id_destino')
                    ->join('oficina_facturacion as ofic', 'ofic.id_oficina', '=', 'dest.oficina_fac')
                    ->select('edif.edificio_nom', 'ofic.id_oficina', 'ofic.oficina_code')
                    ->where('id_edificio', $agency->sidetours_building_code)
                    ->first();

                if ($agencyBaknetResponse) {
                    $agency->sidetours_building_name = preg_replace("/['\"`.,]/", ' ', $agencyBaknetResponse->edificio_nom);
                    $agency->office = $agencyBaknetResponse->id_oficina;
                    $agency->office_name = $agencyBaknetResponse->oficina_code;
                }
            }

            if (in_array($agency->office, $ar_office_backnet) || $ar_office_backnet[0] == -1 || $agency->office == null || $agency->office == '') {
                $arResponse[] = (array) $agency;
            }
        }

        return $this->prepareArrayForJson($arResponse);
    }

    //-----------------------------------------------------------------------------------

}

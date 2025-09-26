<?php

namespace App\Models\buildings;

use App\Traits\FormatTrait;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use function PHPUnit\Framework\returnSelf;

class BuildingGroup extends Model
{

    use FormatTrait;
    protected $hotel_normTable = 'hotel_norm';
    protected $hoteles_unicos = 'hoteles_unicos';
    protected $buildingTable;
    protected $reserveTable;


    public function __construct()
    {
        parent::__construct();
        $this->buildingTable = env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL2');
        $this->reserveTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
    }

    //---------------------------------- STOPSALES 2.0 ----------------------------------

    //Obtener edificios por oficina desde la base de datos datastudio
    public function fetchBuildingsByOfficeAndNameFromDatastudio(?string $office = null, ?string $namebuilding = null): array
    {
        $query = DB::connection('datastudio')->table($this->hotel_normTable);
        if (!empty($namebuilding)) {
            $query->where('NOMBRENORM', 'LIKE', '%' . $namebuilding . '%');
        }
        if (!empty($office)) {
            $query->where('OFICINA', '=', $office);
        }
        $buildingsResponse = $query->get();
        return $buildingsResponse->toArray();
    }

    // Obtener edificios por origen e id de edificio
    public function fetchBuildingByOriginAndId(string $origin, int $idBuilding): array
    {
        $buildingsResponse = DB::connection('datastudio')
            ->table($this->hoteles_unicos . ' as hu')
            ->whereIn('hu.HUNICID', function ($query) use ($origin, $idBuilding) {
                $query->select('HUNICID')
                    ->from($this->hoteles_unicos . ' as hu2')
                    ->where('hu2.origen', $origin)
                    ->where('hu2.id_edificio', $idBuilding)
                    ->where('hu.activo', true);
            })
            ->get();

        return $this->prepareArrayForJson($buildingsResponse->toArray());
    }

    // Obtiene codigo de hotel nombrado por la agencia
    public function fetchCodeBuildingOfAgency(string $origin, int $idBuilding, string $idAgency): array
    {
        $originCode = $origin === 'as400' ? 'A' : 'B';

        $buildingsResponse = DB::connection('odbc')
            ->table('SIRESF.MAP_HOTTO')
            ->select('EDITO', 'PRI')
            ->where('SIST', $originCode)
            ->where('EDISID', $idBuilding)
            ->where('TTOO', $idAgency)
            ->get()->toArray();

        return $this->prepareArrayForJson($buildingsResponse);
    }


    //-----------------------------------------------------------------------------------

    // Not used
    // public function fetchDatastudioByBuildingToGroupWithBuildings(string $office, string $namebuilding): array
    // {
    //     // Construir la consulta base usando Eloquent
    //     $query = DB::connection('datastudio')->table('hotel_norm');

    //     // Añadir condiciones si los valores no están vacíos
    //     if (!empty($namebuilding)) {
    //         $query->where('NOMBRENORM', 'LIKE', '%' . $namebuilding . '%');
    //     }

    //     if (!empty($office)) {
    //         $query->where('OFICINA', $office);
    //     }
    //     $buildingsResponse = $query->get()->toArray();
    //     return $this->prepareArrayForJson($buildingsResponse);
    // }

    //-----------------------------------------------------------------------------------

    //Obtener edificios por oficina 
    public function fetchBuildingsByOfficeFromDatastudio(string $office): array
    {
        $query = DB::connection('datastudio')->table($this->hotel_normTable);

        if (!empty($office)) {
            $query->where('OFICINA', $office);
        }
        $buildingsResponse = $query->get();

        return $this->prepareArrayForJson($buildingsResponse->toArray());
    }

    //---------------------------------- INTEGRACIONES ----------------------------------
    // Obtener edificios mapeados por agencia, ID de edificio y sistema Hub
    public function fetchMapped(int $agency, int|string|null $buildingCode, string $systemHub = 'A')
    {
        $query = DB::connection('odbc')->table($this->buildingTable . ' as map');

        if ($systemHub != 'B') {
            $query->join('SIDE01F.VIEST as vi', 'vi.H0COD', '=', 'map.TEEDIS')
                ->join('SIDE01F.VITO as v', 'v.T0CODTO', '=', 'map.TETTOO')
                ->leftJoin($this->reserveTable . ' as rs', function ($join) {
                    $join->on('v.T0CODTO', '=', 'rs.GHTTOO')
                        ->on('vi.H0COD', '=', 'rs.GHEDI');
                })
                ->leftJoin('SIDE01F.VIEST_ZN23 as zn', 'zn.H0COD', '=', 'rs.GHEDI')
                ->where('map.TEEDIS', '<>', 0)
                ->where('v.T0CODTO', $agency);

            if (!empty($buildingCode)) {
                $query->where('vi.H0COD', $buildingCode);
            }

            $buildingsResponse = $query
                ->selectRaw("
                v.T0CODTO as code_to,
                map.TIMESTAMP as timestamp,
                map.ID_USUARIO as user,
                '???' as user_name,
                MAX(v.T0DENTO1) as name_to,
                MAX(vi.H0COD) as building_code_sidetours,
                MAX(vi.H0NOM) as building_name_sidetours,
                map.TEEDIG as building_code_to,
                MAX(map.NOMHOTT) as building_name_to,
                'AS400' as system_hub,
                MAX(zn.HNOFI) as office,
                MAX(zn.ZONA_ESTA) as office_name,
                CONCAT(MAP.E1,  CONCAT(': ', MAP.CES1)) AS EXTRA_SUP_1,
                CONCAT(MAP.E2,  CONCAT(': ', MAP.CES2)) AS EXTRA_SUP_2,
                CONCAT(MAP.E3,  CONCAT(': ', MAP.CES3)) AS EXTRA_SUP_3,
                CONCAT(MAP.E4,  CONCAT(': ', MAP.CES4)) AS EXTRA_SUP_4,
                CASE
                    WHEN COALESCE(NULLIF(MAP.E1, ''), NULLIF(MAP.E2, ''), NULLIF(MAP.E3, ''), NULLIF(MAP.E4, '')) IS NOT NULL
                    THEN 'YES'
                    ELSE 'NO'
                END AS HAS_EXTRA_SUP

            ")
                ->groupBy(['map.TEEDIG', 'v.T0CODTO', 'map.TESISTEMA', 'map.TIMESTAMP', 'map.ID_USUARIO',  'MAP.E1', 'MAP.E2', ' MAP.E3', 'MAP.E4', ' MAP.CES1', 'MAP.CES2', 'MAP.CES3', 'MAP.CES4'])
                ->orderByDesc('building_code_sidetours', 'BUILDING_NAME_TO')
                ->get();

            foreach ($buildingsResponse as $building) {
                $userResponse = DB::connection('usuarios')
                    ->table('usuarios')
                    ->where('id', $building->user)
                    ->selectRaw("CONCAT(nombre, ', ', maquina_fichar) as NOM")
                    ->first();

                $building->user_name = $userResponse->NOM ?? 'N/D';
                $buildings[$building->building_code_sidetours][] = (array)$building;
            }
        } else {
            $query->where('map.TEEDIS_BCK', '<>', 0)
                ->where('map.TETTOO', $agency)
                ->where('map.TESISTEMA', 'B');

            if (!empty($buildingCode)) {
                $query->where('map.TEEDIS', $buildingCode);
            }

            $buildingsResponse = $query
                ->selectRaw("
                map.TIMESTAMP as timestamp,
                map.ID_USUARIO as user,
                '???' as user_name,
                map.TETTOO as code_to,
                '???' as name_to,
                map.TEEDIS_BCK as building_code_sidetours,
                '???' as building_name_sidetours,
                map.TEEDIG as building_code_to,
                MAX(map.NOMHOTT) as building_name_to,
                'BACKNET' as system_hub,
                '???' as office,
                '???' as office_name
            ")
                ->groupBy(['map.TEEDIG', 'map.TETTOO', 'map.TESISTEMA', 'map.TEEDIS_BCK', 'map.TIMESTAMP', 'map.ID_USUARIO'])
                ->get();

            foreach ($buildingsResponse as $building) {
                $agencyData = DB::connection('backnet')
                    ->table('197_agencies')
                    ->where('id_agencia', $building->code_to)
                    ->select('agencia_nom')
                    ->first();

                $building->name_to = $agencyData->agencia_nom ?? null;

                $buildingData = DB::connection('backnet')
                    ->table('197_edificios as edif')
                    ->join('197_zonas as zona', 'zona.id_zona', '=', 'edif.id_zona')
                    ->join('197_destinos as dest', 'dest.id_destino', '=', 'zona.id_destino')
                    ->join('oficina_facturacion as ofic', 'ofic.id_oficina', '=', 'dest.oficina_fac')
                    ->where('edif.id_edificio', $building->building_code_sidetours)
                    ->select(['edif.edificio_nom', 'ofic.id_oficina', 'ofic.oficina_code'])
                    ->first();

                $building->building_name_sidetours = $buildingData->edificio_nom ?? null;
                $building->office = $buildingData->id_oficina ?? null;
                $building->office_name = $buildingData->oficina_code ?? null;

                $userResponse = DB::connection('usuarios')
                    ->table('usuarios')
                    ->where('id', $building->user)
                    ->selectRaw("CONCAT(nombre, ', ', maquina_fichar) as NOM")
                    ->first();

                $building->user_name = $userResponse->NOM ?? 'N/D';
                $buildings[$building->building_code_sidetours][] = (array)$building;
            }
        }
        return $this->prepareArrayForJson($buildings);
    }

    // Obtener agencias con edificios mapeados
    public function fetchAgenciesWithMappedBuildings()
    {
        // Query para SIDE_INT
        $sideIntAgencies = DB::connection('odbc')
            ->table('SIDE_INT.MAP_HOTEL AS MAPHOTEL')
            ->selectRaw("
                MAPHOTEL.TETTOO AS AGENCY_ID,
                TTOO.T0DENTO1 AS AGENCY_NAME,
                'AS400' AS SYSTEM,
                COUNT(MAPHOTEL.TEEDIS) AS AGENCY_BUILDINGS_MAPPED_COUNT,
                LISTAGG(MAPHOTEL.TEEDIS, ',') WITHIN GROUP (ORDER BY MAPHOTEL.TEEDIS) AS AGENCY_BUILDINGS_MAPPED_IDS
            ")
            ->join('SIDE01F.VITO AS TTOO', 'TTOO.T0CODTO', '=', 'MAPHOTEL.TETTOO')
            ->where('MAPHOTEL.TEAB', '<>', 'B')
            ->where('MAPHOTEL.TESISTEMA', '=', 'A')
            ->groupBy('MAPHOTEL.TETTOO', 'TTOO.T0DENTO1')
            ->get()
            ->toArray();

        // Query para BACKNET
        $backnetAgencies = DB::connection('odbc')
            ->table($this->buildingTable . ' AS MAPHOTEL')
            ->selectRaw("
                MAPHOTEL.TETTOO AS AGENCY_ID,
                'XXX' AS AGENCY_NAME,
                'BACKNET' AS SYSTEM,
                COUNT(MAPHOTEL.TEEDIS) AS AGENCY_BUILDINGS_MAPPED_COUNT,
                LISTAGG(MAPHOTEL.TEEDIS, ',') WITHIN GROUP (ORDER BY MAPHOTEL.TEEDIS) AS AGENCY_BUILDINGS_MAPPED_IDS
            ")
            ->where('MAPHOTEL.TEAB', '<>', 'B')
            ->where('MAPHOTEL.TESISTEMA', '=', 'B')
            ->groupBy('MAPHOTEL.TETTOO')
            ->get()
            ->toArray();

        // Combinar resultados
        $agenciesResponse = array_merge($sideIntAgencies, $backnetAgencies);

        // Procesar resultados
        $agenciesWithBuildings = array_map(function ($agency) {
            if ($agency->agency_name === 'XXX') {
                // Buscar el nombre de la agencia usando Eloquent con conexión backnet
                $agencyName = DB::connection('backnet')
                    ->table('197_agencies')
                    ->where('id_agencia', $agency->agency_id)
                    ->value('agencia_nom');

                if ($agencyName) {
                    $agency->agency_name = $agencyName;
                }
            }
            return (array) $agency;
        }, $agenciesResponse);

        // Preparar los datos para JSON
        return $this->prepareArrayForJson($agenciesWithBuildings);
    }

    // Obtener edificios no mapeados
    public function fetchUnmapped(): array
    {
        // Obtener los datos de las agencias y edificios sin usar SQL manual
        $buildingsResponse = DB::connection('odbc')
            ->table($this->reserveTable)
            ->select([
                'GHTTOO AS agency_code',
                'T0DENTO1 AS agency_name',
                'GHEDIG AS agency_building_code',
                'NOMEDIG AS agency_building_name',
                'SISTEMA AS system_hub'
            ])
            ->leftJoin($this->buildingTable, function ($join) {
                $join->on('GHTTOO', '=', 'TETTOO')
                    ->on('GHEDIG', '=', 'TEEDIG')
                    ->where('TEAB', '<>', 'B');
            })
            ->leftJoin('SIDE01F.VITO', 'T0CODTO', '=', 'GHTTOO')
            ->whereNull('TEEDIS')
            ->groupBy('GHTTOO', 'T0DENTO1', 'GHEDIG', 'NOMEDIG', 'SISTEMA')
            ->get();

        // Procesar las respuestas
        $buildingsResponsePro = $buildingsResponse->map(function ($b) {
            // Verificar si el sistema_hub es 'B' para obtener el nombre de la agencia desde otro modelo
            if ($b->system_hub == 'B') {
                $agency_name = DB::connection('backnet')
                    ->table('197_agencies')
                    ->where('id_agencia', $b->agency_code)
                    ->value('agencia_nom');
            } else {
                $agency_name = $b->agency_name;
            }

            // Devolver los datos procesados
            return [
                'agency_code' => $b->agency_code,
                'agency_name' => $agency_name,
                'agency_building_code' => $b->agency_building_code,
                'agency_building_name' => $b->agency_building_name,
                'system_hub' => $b->system_hub
            ];
        });

        // Convertir el array a utf8 y limpiar los resultados
        return $this->prepareArrayForJson($buildingsResponsePro->toArray());
    }

    //-----------------------------------------------------------------------------------


}

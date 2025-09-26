<?php

namespace App\Models\accommodations;

use App\Models\offices\Office;
use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AccommodationGroup extends Model
{
    protected $connection = 'datastudio';
    protected $accommodationMapTable;
    protected $reservationTable;
    protected $buildingMapTable;

    use FormatTrait;

    public function __construct()
    {
        parent::__construct();
        $this->accommodationMapTable = env('DB2_ACCOMMODATION_MAP_TABLE', 'SIDE_INT.MAP_ACO');
        $this->reservationTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
        $this->buildingMapTable = env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL');
    }
    public function getAccommodations(): array
    {
        return $this->Accommodations;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    // Obtener codigo de acomodacion nombrado por la agencia
    public function fetchCodeAcoOfBuilding(string $origin, int $idBuilding, string $idAgency, string $codeAco): array
    {
        $originCode = $origin === 'as400' ? 'A' : 'B';

        // Normalizamos y convertimos en array
        $codeAcoList = array_map('trim', explode(',', $codeAco));

        $acoResponse = DB::connection('odbc')
            ->table('SIRESF.MAP_ACOTO')
            ->select('PR', 'TOACO', 'SIDACO')
            ->where('SIST', $originCode)
            ->where('SIDEDI', $idBuilding)
            ->where('TTOO', $idAgency)
            ->whereIn('SIDACO', $codeAcoList)
            ->get()
            ->toArray();

        return $this->prepareArrayForJson($acoResponse);
    }


    // Obtener acomodaciones por edificio unificando en grupo desde backnet y AS400
    public function fetchAccoByBuildingFromDatastudio(string $hotelName, int $limit = null): array
    {
        // Paso 1: Buscar el hotel en la tabla `hotel_norm` en `datastudio`
        $hotelResult = DB::connection('datastudio')
            ->table('hotel_norm')
            ->select('IDS_AS', 'IDS_BCK')
            ->where('NOMBRENORM', 'LIKE', "%$hotelName%")
            ->first();

        if (!$hotelResult) {
            return [
                'error' => 'No se encontró el hotel especificado.',
            ];
        }
        // Extraer los IDs de AS400 y Backnet
        $idsAs400 = array_filter(explode(',', $hotelResult->IDS_AS ?? ''));
        $idsBacknet = array_filter(explode(',', $hotelResult->IDS_BCK ?? ''));

        $allAccommodations = [];

        // Paso 2: Buscar acomodaciones en AS400
        if (!empty($idsAs400)) {
            $as400Results = DB::connection('odbc')
                ->table('SIDE01F.SIACOM')
                ->select('DESAC1 AS descaco', 'H0COD AS id_edi', 'ACO1 as aco')
                ->whereIn('H0COD', $idsAs400)
                ->get();

            foreach ($as400Results as $row) {
                $allAccommodations[] = [
                    'id_elemento' => "{$row->aco}_{$row->id_edi}_as400",
                    'origin' => 'as400',
                    'id_edificio' => $row->id_edi,
                ];
            }
        }

        // Paso 3: Buscar acomodaciones en Backnet
        if (!empty($idsBacknet)) {
            $backnetResults = DB::connection('backnet')
                ->table('197_acomod')
                ->select('id_acomod', 'id_edificio')
                ->where('acomod_activa', 1)
                ->whereIn('id_edificio', $idsBacknet)
                ->get();

            foreach ($backnetResults as $row) {
                $allAccommodations[] = [
                    'id_elemento' => "{$row->id_acomod}_backnet",
                    'origin' => 'backnet',
                    'id_edificio' => $row->id_edificio,
                ];
            }
        }

        // Paso 4: Buscar registros en el mismo grupo en `grp_grupos_elementos`
        $groupedResults = [];
        foreach ($allAccommodations as $accommodation) {
            $groupResults = DB::connection('datastudio')
                ->table('grp_grupos_elementos')
                ->select('id_grupo', 'id_elemento')
                ->where('id_elemento', $accommodation['id_elemento'])
                ->get();

            foreach ($groupResults as $groupRow) {
                $groupedResults[] = [
                    'id_accommodation' => $accommodation['id_elemento'],
                    'origin' => $accommodation['origin'],
                    'id_edificio' => $accommodation['id_edificio'],
                    'id_grupo' => $groupRow->id_grupo,
                ];
            }
        }

        // Opcional: Limitar los resultados si se proporciona un límite
        if (!is_null($limit)) {
            $groupedResults = array_slice($groupedResults, 0, $limit);
        }

        return $groupedResults;
    }
    // Obtener acomodaciones mapeadas por origen e id edificio
    public function fetchMappedAccoByOriginAndBuildingIdFromDatastudio(string $origin, string $idBuilding, int $limit = null): array
    {
        // Paso 1: Buscar el hotel en `hoteles_unicos` desde `datastudio`
        $hotelResult = DB::connection('datastudio')
            ->table('hoteles_unicos as hu')
            ->select('hunicid', 'origen', 'id_edificio')
            ->whereIn(
                'hu.HUNICID',
                DB::connection('datastudio')
                    ->table('hoteles_unicos as hu2')
                    ->select('HUNICID')
                    ->where('hu2.origen', $origin)
                    ->where('hu2.id_edificio', $idBuilding)
            )
            ->get();

        // Verificar si se encontró el hotel
        if ($hotelResult->isEmpty()) {
            return ['error' => 'No se encontró el hotel especificado.'];
        }

        $groupedResults = [];

        // Paso 2: Procesar cada hotel encontrado
        foreach ($hotelResult as $hotel) {
            $accommodations = [];

            if ($hotel->origen === 'backnet') {
                // Consulta específica para origen `backnet`
                $accommodations = DB::connection('backnet')
                    ->table('197_acomod')
                    ->where('acomod_activa', 1)
                    ->where('id_edificio', $hotel->id_edificio)
                    ->get();

                // Estandarizar resultados de `backnet`
                foreach ($accommodations as $accommodation) {
                    $groupedResults[] = [
                        'id_accommodation' => (int) $accommodation->id_acomod,
                        'name_accommodation' => $accommodation->acomod_des,
                        'code_accommodation' => $accommodation->acomod_cod,
                        'origin' => 'backnet',
                        'id_edificio' => (int) $accommodation->id_edificio,
                        'id_grupo' => (int) $hotel->hunicid,
                    ];
                }
            } elseif ($hotel->origen === 'as400') {
                // Consulta específica para origen `as400`
                $accommodations = DB::connection('odbc')
                    ->table('SIDE01F.SIACOM')
                    ->where('H0COD', $hotel->id_edificio)
                    ->get();

                // Estandarizar resultados de `as400`
                foreach ($accommodations as $accommodation) {
                    $groupedResults[] = [
                        'id_accommodation' => (string) $accommodation->aco1,
                        'name_accommodation' => mb_convert_encoding($accommodation->desac1, 'UTF-8', 'auto'),
                        'code_accommodation' => (string) $accommodation->aco1,
                        'id_edificio' => (int) $accommodation->h0cod,
                        'id_grupo' => (int) $hotel->hunicid,
                        'origin' => 'as400',
                    ];
                }
            }
        }

        return $groupedResults;
    }
    //-----------------------------------------------------------------------------------
    // Obtener Acomodaciones por origen e id de edificio
    public function fetchAccoByOriginAndBuildingIdFromDatastudio(string $origin, string $idBuilding, int $limit = null): array
    {
        // Paso 1: Buscar el hotel en la tabla `hotel_norm` en `datastudio`
        $hotelResult = DB::connection('datastudio')
            ->table('hoteles_unicos as hu')
            ->select('hunicid', 'origen', 'id_edificio')
            ->whereIn('hu.HUNICID', function ($query) use ($origin, $idBuilding) {
                $query->select('HUNICID')
                    ->from('hoteles_unicos as hu2')
                    ->where('hu2.origen', 'like', '%' . $origin . '%')
                    ->where('hu2.id_edificio', $idBuilding);
            })
            ->get();

        if ($hotelResult->isEmpty()) {
            return [
                'error' => 'No se encontró el hotel especificado.',
            ];
        }

        $groupedResults = [];

        // Paso 2: Procesar cada hotel encontrado
        foreach ($hotelResult as $hotel) {
            $accommodations = [];

            if ($hotel->origen === 'backnet') {
                // Consulta para origen `backnet`
                $accommodations = DB::connection('backnet')
                    ->table('197_acomod')
                    ->select('id_acomod as id_elemento', 'id_edificio')
                    ->where('acomod_activa', 1)
                    ->where('id_edificio', $hotel->id_edificio)
                    ->get();

                // Estandarizar resultados de `backnet`
                foreach ($accommodations as $accommodation) {
                    $groupedResults[] = [
                        'id_accommodation' => (int) $accommodation->id_elemento,
                        'origin' => 'backnet',
                        'id_edificio' => (int) $accommodation->id_edificio,
                        'id_grupo' => (int) $hotel->hunicid,
                    ];
                }
            } elseif ($hotel->origen === 'as400') {
                // Consulta para origen `as400`
                $accommodations = DB::connection('odbc')
                    ->table('SIDE01F.SIACOM')
                    ->select('DESAC1 as descaco', 'H0COD as id_edi', 'ACO1 as aco')
                    ->where('H0COD', $hotel->id_edificio)
                    ->get();

                // Estandarizar resultados de `as400`
                foreach ($accommodations as $accommodation) {
                    $groupedResults[] = [
                        'id_accommodation' => (string) $accommodation->aco,
                        'origin' => 'as400',
                        'id_edificio' => (int) $accommodation->id_edi,
                        'id_grupo' => (int) $hotel->hunicid,
                    ];
                }
            }
        }

        return $groupedResults;
    }




    //---------------------------------- INTEGRACIONES ----------------------------------

    // Obtener acomodaciones mapeadas por agencia, código de edificio y sistema Hub
    public function fetchMappedAccoByAgencyAndBuilding(int $agencyCode, int $buildingCode = 0, string $systemHub = 'A'): array
    {
        if ($systemHub == 'A') {
            $query = DB::connection('odbc')->table($this->accommodationMapTable . ' AS MAP')
                ->selectRaw("
                    VITO.T0CODTO AS CODE_TO,
                    MAP.TIMESTAMP AS TIMESTAMP,
                    MAP.ID_USUARIO AS USER,
                    '???' AS USER_NAME,
                    'AS400' AS SYSTEM_HUB,
                    MAX(ZN.HNOFI) AS OFFICE,
                    MAX(ZN.ZONA_ESTA) AS OFFICE_NAME,
                    VITO.T0CODTO AS AGENCY_CODE,
                    MAX(VITO.T0DENTO1) AS AGENCY_NAME,
                    MAX(VI.H0COD) AS SIDETOURS_BUILDING_CODE,
                    MAX(VI.H0NOM) AS SIDETOURS_BUILDING_NAME,
                    MAX(MAP.TASAC) AS SIDETOURS_ACCOMMODATION_CODE,
                    MAX(MAP.TASAC2) AS SIDETOURS_AUXILIAR_ACCOMMODATION_CODE,
                    MAX(ACO.DESAC1) AS SIDETOURS_ACCOMMODATION_NAME,
                    MAX(MAP.TAFINI) AS ACCOMMODATION_MAP_START,
                    MAX(MAP.TAFFIN) AS ACCOMMODATION_MAP_END,
                    MAP.TASLT AS AGENCY_ACCOMMODATION_CODE,
                    MAX(RE.NOMACOG) AS AGENCY_ACCOMMODATION_NAME,
                    RE.GHEDIG AS AGENCY_BUILDING_CODE,
                    MAX(RE.NOMEDIG) AS AGENCY_BUILDING_NAME
                ")
                ->leftJoin('SIDE01F.VIEST AS VI', 'VI.H0COD', '=', 'MAP.TAEDIS')
                ->leftJoin('SIDE01F.SIACOM AS ACO', function ($join) {
                    $join->on('ACO.H0COD', '=', 'MAP.TAEDIS')
                        ->on('ACO.ACO1', '=', 'MAP.TASAC');
                })
                ->leftJoin('SIDE01F.VITO AS VITO', 'VITO.T0CODTO', '=', 'MAP.TATTOO')
                ->leftJoin($this->reservationTable . ' AS RE', function ($join) {
                    $join->on('RE.GHTTOO', '=', 'MAP.TATTOO')
                        ->where('RE.GHAB', '<>', 'B')
                        ->on('RE.GHACOG', '=', 'MAP.TASLT')
                        ->on('RE.GHEDI', '=', 'MAP.TAEDIS');
                })
                ->leftJoin('SIDE01F.VIEST_ZN23 AS ZN', 'ZN.H0COD', '=', 'MAP.TAEDIS')
                ->where('MAP.TATTOO', $agencyCode)
                ->where('MAP.TAAB', '<>', 'B');

            // Si hay un código de edificio, lo añadimos
            if ($buildingCode !== 0) {
                $query->where('MAP.TAEDIS', $buildingCode);
            }

            $query->groupBy('MAP.TIMESTAMP', 'MAP.ID_USUARIO', 'VITO.T0CODTO', 'RE.GHEDIG', 'MAP.TASLT')
                ->orderBy('MAP.TASLT');

            $accommodations = $query->get();

            $arResponse = [];

            foreach ($accommodations as $b) {
                // Busca el nombre de usuario en la tabla de usuarios
                $userResponse = DB::connection('usuarios')
                    ->table('usuarios')
                    ->selectRaw('CONCAT(nombre, ", ", maquina_fichar) AS NOM')
                    ->where('id', $b->user)
                    ->first();

                // Asigna el nombre del usuario o 'N/D' si no se encontró
                $b->user_name = $userResponse ? $userResponse->NOM : 'N/D';

                $arResponse[] = $b;
            }

            return $this->prepareArrayForJson($arResponse);
        } else {
            // Consulta modificada para el sistema 'B'
            $query = DB::connection('odbc')->table($this->accommodationMapTable . ' AS MAP')
                ->selectRaw("
                    'B' AS SYSTEM_HUB,
                    MAP.TIMESTAMP AS TIMESTAMP,
                    MAP.ID_USUARIO AS USER,
                    '???' AS USER_NAME,
                    '???' AS OFFICE,
                    '???' AS OFFICE_NAME,
                    MAP.TATTOO AS AGENCY_CODE,
                    MAP.TATTOO AS CODE_TO,
                    MAX(MAP.TAEDIS_BCK) AS SIDETOURS_BUILDING_CODE,
                    '???' AS SIDETOURS_BUILDING_NAME,
                    MAX(MAP.TASACBCK) AS SIDETOURS_ACCOMMODATION_CODE,
                    MAX(MAP.TASAC2) AS SIDETOURS_AUXILIAR_ACCOMMODATION_CODE,
                    MAX(MAP.TACONAME) AS SIDETOURS_ACCOMMODATION_NAME,
                    MAX(MAP.TAFINI) AS ACCOMMODATION_MAP_START,
                    MAX(MAP.TAFFIN) AS ACCOMMODATION_MAP_END,
                    MAP.TASLT AS AGENCY_ACCOMMODATION_CODE,
                    MAX(MAP.TACONAME) AS AGENCY_ACCOMMODATION_NAME
                ")
                ->leftJoin('SIDE01F.VIEST AS VI', 'VI.H0COD', '=', 'MAP.TAEDIS_BCK')
                ->leftJoin('SIDE01F.SIACOM AS ACO', function ($join) {
                    $join->on('ACO.H0COD', '=', 'MAP.TAEDIS_BCK')
                        ->on('ACO.ACO1', '=', 'MAP.TASAC');
                })
                ->where('MAP.TATTOO', $agencyCode)
                ->where('MAP.TAAB', '<>', 'B');

            // Si se proporciona un código de edificio, lo añadimos a la consulta
            if ($buildingCode !== 0) {
                $query->where('MAP.TAEDIS_BCK', $buildingCode);
            }

            $query->groupBy('MAP.TIMESTAMP', 'MAP.TATTOO', 'MAP.TAEDIS_BCK', 'MAP.ID_USUARIO', 'MAP.TASLT')
                ->orderBy('MAP.TASLT');

            $accommodations = $query->get();
        }

        $arResponse = [];
        foreach ($accommodations as $building) {
            // Busca el nombre de la agencia en la tabla de agencias
            $agencyName = DB::connection('backnet')
                ->table('197_agencies')
                ->select('agencia_nom')
                ->where('id_agencia', $agencyCode)
                ->limit(1)
                ->first();

            $building->name_to = $agencyName ? $agencyName->agencia_nom : null;

            // Busca el nombre del edificio y la oficina en la tabla de edificios y oficinas
            $buildingInfo = DB::connection('backnet')
                ->table('197_edificios AS edif')
                ->join('197_zonas AS zona', 'zona.id_zona', '=', 'edif.id_zona')
                ->join('197_destinos AS dest', 'dest.id_destino', '=', 'zona.id_destino')
                ->join('oficina_facturacion AS ofic', 'ofic.id_oficina', '=', 'dest.oficina_fac')
                ->select('edif.edificio_nom', 'ofic.id_oficina', 'ofic.oficina_code')
                ->where('id_edificio', $building->sidetours_building_code)
                ->limit(1)
                ->first();

            if ($buildingInfo) {
                $building->sidetours_building_name = $buildingInfo->edificio_nom;
                $building->office = $buildingInfo->id_oficina;
                $building->office_name = $buildingInfo->oficina_code;
            } else {
                $building->sidetours_building_name = null;
            }

            // Busca el nombre de usuario en la tabla de usuarios
            $userName = DB::connection('usuarios')
                ->table('usuarios')
                ->selectRaw('CONCAT(nombre, ", ", maquina_fichar) AS NOM')
                ->where('id', $building->user)
                ->first();

            $building->user_name = $userName ? $userName->NOM : 'N/D';

            $arResponse[] = $building;
        }

        return $this->prepareArrayForJson($arResponse);
    }

    // Obtener agencias con acomodaciones mapeadas
    public function fetchAgenciesWithMappedAcco()
    {
        // Obtener las agencias con alojamiento mapeado para el sistema 'A'
        $agenciesA = DB::connection('odbc')->table($this->accommodationMapTable)
            ->selectRaw("
        MAPACO.TATTOO AS AGENCY_ID,
        TTOO.T0DENTO1 AS AGENCY_NAME,
        'AS400' AS SYSTEM,
        COUNT(MAPACO.TASAC) AS AGENCY_ACCOMODS_MAPPED_COUNT,
        LISTAGG(DISTINCT MAPACO.TAEDIS, ',') WITHIN GROUP (ORDER BY MAPACO.TAEDIS) AS AGENCY_BUILDINGS_MAPPED_IDS")
            ->from('SIDE_INT.MAP_ACO AS MAPACO')
            ->join('SIDE01F.VITO AS TTOO', 'TTOO.T0CODTO', '=', 'MAPACO.TATTOO')
            ->where('MAPACO.TAAB', '<>', 'B')
            ->where('MAPACO.TASISTEMA', '=', 'A')
            ->groupBy('MAPACO.TATTOO', 'TTOO.T0DENTO1')
            ->get();

        // Obtener las agencias con alojamiento mapeado para el sistema 'B'
        $agenciesB = DB::connection('odbc')->table($this->accommodationMapTable)
            ->selectRaw("
        MAPACO.TATTOO AS AGENCY_ID,
        'XXX' AS AGENCY_NAME,
        'BACKNET' AS SYSTEM,
        COUNT(MAPACO.TASAC) AS AGENCY_ACCOMODS_MAPPED_COUNT,
        LISTAGG(DISTINCT MAPACO.TAEDIS, ',') WITHIN GROUP (ORDER BY MAPACO.TAEDIS) AS AGENCY_BUILDINGS_MAPPED_IDS")
            ->from('SIDE_INT.MAP_ACO AS MAPACO')
            ->where('MAPACO.TAAB', '<>', 'B')
            ->where('MAPACO.TASISTEMA', '=', 'B')
            ->groupBy('MAPACO.TATTOO')
            ->get();

        // Combinar ambas respuestas
        $agenciesResponse = $agenciesA->merge($agenciesB);

        $agenciesWithBuildings = [];

        foreach ($agenciesResponse as $agency) {
            // Verificar si el nombre de la agencia es 'XXX', lo que indica que debe buscarse en la base 'backnet'
            if ($agency->agency_name == 'XXX') {
                $agencyName = DB::connection('backnet')->table('197_agencies')
                    ->where('id_agencia', $agency->agency_id)
                    ->pluck('agencia_nom')
                    ->first();

                // Actualizar el nombre de la agencia
                $agency->agency_name = $agencyName ?: 'Unknown'; // Usamos 'Unknown' si no se encuentra el nombre
            }

            $agenciesWithBuildings[] = $agency;
        }

        return $this->prepareArrayForJson($agenciesWithBuildings);
    }

    // Obtener acomodaciones no mapeadas por oficina, agencia y edificio
    public function fetchUnmappedAcco(int $office = -1, int $agencyCode = 0, int $sidetoursBuildingCode = 0): array
    {
        // Obtener el array de oficinas
        $ar_office = Office::getOfficeArray($office);
        // Obtener el array de oficinas backnet
        $ar_office_backnet = Office::getOfficeBacknetArray($office);

        // Consulta principal para el sistema 'A'
        $accommodationsA = DB::connection('odbc')
            ->table($this->reservationTable . ' as RE')
            ->select([
                'VI.HNOFI as OFFICE',
                'ZONA_ESTA as OFFICE_NAME',
                'SISTEMA as SYSTEM_HUB',
                'GHTTOO as AGENCY_CODE',
                'T0DENTO1 as AGENCY_NAME',
                'GHEDIG as AGENCY_BUILDING_CODE',
                'NOMEDIG as AGENCY_BUILDING_NAME',
                DB::raw('CASE WHEN TEEDIS IS NULL THEN 0 ELSE TEEDIS END AS SIDETOURS_BUILDING_CODE'),
                'VI.H0NOM as SIDETOURS_BUILDING_NAME',
                'GHACOG as AGENCY_ACCOMMODATION_CODE',
                'NOMACOG as AGENCY_ACCOMMODATION_NAME'
            ])
            ->leftJoin($this->accommodationMapTable . ' as MAP', function ($join) {
                $join->on('MAP.TATTOO', '=', 'RE.GHTTOO')
                    ->on('MAP.TAEDIS', '=', 'RE.GHEDI')
                    ->on('MAP.TASLT', '=', 'RE.GHACOG')
                    ->where('MAP.TAAB', '<>', 'B');
            })
            ->leftJoin($this->buildingMapTable . ' as MAPH', function ($join) {
                $join->on('MAPH.TETTOO', '=', 'RE.GHTTOO')
                    ->on('MAPH.TEEDIG', '=', 'RE.GHEDIG')
                    ->where('MAPH.TEAB', '<>', 'B');
            })
            ->leftJoin('SIDE01F.VITO as VITO', 'VITO.T0CODTO', '=', 'RE.GHTTOO')
            ->leftJoin('SIDE01F.VIEST_ZN23 as VI', 'VI.H0COD', '=', 'MAPH.TEEDIS')
            ->where('GHFPROC', '=', '')
            ->where('GHHPROC', '=', '')
            ->where('MAP.TASAC', '=', null)
            ->where('SISTEMA', '=', 'A')
            ->whereNotIn('GHFREE', ['H', 'X']);

        // Filtros adicionales
        if ($agencyCode !== 0) {
            $accommodationsA->where('GHTTOO', $agencyCode);
            if ($sidetoursBuildingCode !== 0) {
                $accommodationsA->where('GHEDI', $sidetoursBuildingCode);
            }
        }

        if ($ar_office[0] > 0) {
            $accommodationsA->where(function ($query) use ($ar_office) {
                $query->whereIn('VI.HNOFI', $ar_office)
                    ->orWhereNull('VI.HNOFI');
            });
        }

        $accommodationsA = $accommodationsA->groupBy(['GHTTOO', 'HNOFI', 'ZONA_ESTA', 'T0DENTO1', 'GHEDIG', 'NOMEDIG', 'TEEDIS', 'H0NOM', 'GHACOG', 'NOMACOG', 'TASAC', 'SISTEMA'])
            ->get();

        // Consulta para el sistema 'B'
        $accommodationsB = DB::connection('odbc')
            ->table($this->reservationTable . ' as RE')
            ->select([
                DB::raw("'' as OFFICE"),
                DB::raw("'' as OFFICE_NAME"),
                'SISTEMA as SYSTEM_HUB',
                'GHTTOO as AGENCY_CODE',
                DB::raw("'XXX' as AGENCY_NAME"),
                'GHEDIG as AGENCY_BUILDING_CODE',
                'NOMEDIG as AGENCY_BUILDING_NAME',
                DB::raw('CASE WHEN TEEDIS_BCK IS NULL THEN 0 ELSE TEEDIS_BCK END AS SIDETOURS_BUILDING_CODE'),
                DB::raw("'???' as SIDETOURS_BUILDING_NAME"),
                'GHACOG as AGENCY_ACCOMMODATION_CODE',
                'NOMACOG as AGENCY_ACCOMMODATION_NAME'
            ])
            ->leftJoin($this->accommodationMapTable . ' as MAP', function ($join) {
                $join->on('MAP.TATTOO', '=', 'RE.GHTTOO')
                    ->on('MAP.TAEDIS_BCK', '=', 'RE.GHEDI_B')
                    ->on('MAP.TASLT', '=', 'RE.GHACOG')
                    ->where('MAP.TAAB', '<>', 'B');
            })
            ->leftJoin($this->buildingMapTable . ' as MAPH', function ($join) {
                $join->on('MAPH.TETTOO', '=', 'RE.GHTTOO')
                    ->on('MAPH.TEEDIG', '=', 'RE.GHEDIG')
                    ->where('MAPH.TEAB', '<>', 'B');
            })
            ->where('GHFPROC', '=', '')
            ->where('GHHPROC', '=', '')
            ->where('SISTEMA', '=', 'B')
            ->where('MAP.TASACBCK', '=', null)
            ->whereNotIn('GHFREE', ['H', 'X']);

        if ($agencyCode !== 0) {
            $accommodationsB->where('GHTTOO', $agencyCode);
            if ($sidetoursBuildingCode !== 0) {
                $accommodationsB->where('GHEDI', $sidetoursBuildingCode);
            }
        }

        $accommodationsB = $accommodationsB->groupBy(['GHTTOO', 'GHEDIG', 'NOMEDIG', 'TEEDIS_BCK', 'GHACOG', 'NOMACOG', 'TASAC', 'SISTEMA'])
            ->get();

        // Combinar respuestas
        $accommodationsResponse = $accommodationsA->merge($accommodationsB);

        $arResponse = [];

        foreach ($accommodationsResponse as $agency) {
            if ($agency->agency_name === "XXX" || $agency->sidetours_building_name === '???') {
                // Obtener datos adicionales de las tablas locales
                $agencyName = DB::connection('backnet')
                    ->table('197_agencies')
                    ->where('id_agencia', $agency->agency_code)
                    ->value('agencia_nom');

                $buildingData = DB::connection('backnet')
                    ->table('197_edificios as edif')
                    ->join('197_zonas as zona', 'zona.id_zona', '=', 'edif.id_zona')
                    ->join('197_destinos as dest', 'dest.id_destino', '=', 'zona.id_destino')
                    ->join('oficina_facturacion as ofic', 'ofic.id_oficina', '=', 'dest.oficina_fac')
                    ->where('id_edificio', $agency->sidetours_building_code)
                    ->first(['edif.edificio_nom', 'ofic.id_oficina', 'ofic.oficina_code']);

                if ($agencyName) {
                    $agency->agency_name = $agencyName;
                }

                if ($buildingData) {
                    $agency->sidetours_building_name = preg_replace("/['\"`.,]/", ' ', $buildingData->edificio_nom);
                    $agency->office = $buildingData->id_oficina;
                    $agency->office_name = $buildingData->oficina_code;
                }
            }

            if (in_array($agency->office, $ar_office_backnet) || $ar_office_backnet[0] === -1 || is_null($agency->office) || $agency->office === '') {
                $arResponse[] = (array) $agency;
            }
        }

        return $this->prepareArrayForJson($arResponse);
    }
}

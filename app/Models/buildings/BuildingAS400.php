<?php

namespace App\Models\buildings;

use Illuminate\Database\Eloquent\Model;
use App\Traits\FormatTrait;
use Exception;
use Illuminate\Support\Facades\DB;

class BuildingAS400 extends Model
{
    use FormatTrait;

    protected $connection = 'odbc';
    protected $viestTable_zn3 = 'side01f.viest_zn3';
    protected $viestTable = 'SIDE01F.VIEST';
    protected $reserveTable;
    protected $buildingMapTable;
    protected $vitoTable = 'SIDE01F.VITO';
    protected $tableStopMails = 'SIDE01F.EDMAILSS';

    public function __construct()
    {
        parent::__construct();
        $this->reserveTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
        $this->buildingMapTable = env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL');
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function fetchBuildingsByOfficeFromAS400(string $office)
    {
        $query = $this->from($this->viestTable_zn3)
            ->join('SIDETARF.SITITT', 'H0COD', '=', 'TITEDI');

        if (!empty($office)) {
            if ($office === 'AGP') {
                // Si la oficina es 'AGP', excluir MAH, IBZ y PMI
                $query->whereNotIn('codzon', ['MAH', 'IBZ', 'PMI'])
                    ->where('TITFFI', '>=', now()->toDateString());
            } else {
                // Si no es 'AGP', filtrar por la oficina
                $query->where('codzon', $office)
                    ->where('TITFFI', '>=', now()->toDateString());
            }
        }

        // Seleccionamos solo los campos deseados
        $query->select('H0COD', 'H0NOM', 'CODZON')
            ->groupBy('H0COD', 'H0NOM', 'CODZON');

        $results = $query->get()->toArray();

        return $this->prepareArrayForJson($results);
    }



    // Obtener edificios por id de edificio 
    public function fetchBuildingByIdFromAS400(int $buildingId): array
    {
        $query = $this->from($this->viestTable_zn3)
            ->where('H0COD', $buildingId);
        $results = $query->get()->toArray();
        return $this->prepareArrayForJson($results);
    }

    // Obtener email del hotel por building_id (CODEDI)
    public function fetchBuildingEmailByIdFromAS400(int $buildingId): array
    {
        $query = $this->from($this->tableStopMails)
            ->where('CODEDI', $buildingId)
            ->select('MAILSTOP');
        $results = $query->get()->toArray();
        return $this->prepareArrayForJson($results);
    }


    //-----------------------------------------------------------------------------------

    //Obtener edificios por agencia o buildingCode no mapeado desde AS400
    public function fetchAgencyBuildingsFromAS400(int $agency, int|string|null $buildingCode = null, bool $unmapped = false): array
    {
        $query = $this->from($this->reserveTable . ' AS RES')
            ->selectRaw(
                "RES.GHEDIG AS BUILDING_CODE,
            MAX(RES.NOMEDIG) AS BUILDING_NAME,
            MAX(V.T0DENTO1) AS AGENCY_NAME,
            MAX(RES.GHTTOO) AS AGENCY_CODE"
            )
            ->join('SIDE01F.VITO AS V', 'V.T0CODTO', '=', 'RES.GHTTOO')
            ->where('V.T0CODTO', $agency);

        // Filtrar por código de edificio
        if ($buildingCode !== null) {
            $query->where('RES.GHEDIG', $buildingCode);
        }

        // Edificios no mapeados
        if ($unmapped) {
            $query->where('RES.GHEDI', 0);
        }
        $query->groupBy('RES.GHEDIG');
        $results = $query->get()->toArray();
        return $this->prepareArrayForJson($results);
    }

    // Obtiene un edificio de agencia este mapeado  por codigo de agencia, edificio y sistema
    public function fetchMappedAgencyBuilding(int $agencyCode, int|string $buildingCode, string $systemHub = 'A')
    {
        $query = $this->from($this->buildingMapTable . ' AS M')
            ->selectRaw('
                M.TEEDIS AS SIDETOURS_BUILDING,
                V.H0NOM AS SIDETOURS_BUILDING_NAME,
                M.TESISTEMA AS SYSTEM_HUB
            ')
            ->leftJoin('SIDE01F.VIEST AS V', 'V.H0COD', '=', 'M.TEEDIS')
            ->where('M.TETTOO', $agencyCode)
            ->where('M.TEEDIG', $buildingCode)
            ->where('M.TESISTEMA', $systemHub);

        $buildingsResponse = $query->get()->toArray();

        return $this->prepareArrayForJson($buildingsResponse);
    }

    // Obtiene un edificio mapeado por codigo de agencia y codigo de edificio 
    public function fetchMappedBuilding(int $agency, int|string $buildingCode)
    {
        $buildingsResponse = $this->from($this->buildingMapTable . ' as M')
            ->leftJoin('SIDE01F.VIEST as E', 'M.TEEDIS', '=', 'E.h0cod')
            ->leftJoin('SIDE01F.VITO as T', 'M.TETTOO', '=', 'T.t0codto')
            ->select([
                'M.TETTOO as cod_ttoo',
                'M.TEEDIG as cod_edi_ttoo',
                'M.nomhott as nombre_edi_ttoo',
                'M.TEEDIS as cod_edi_sidetours',
                'E.h0nom as nombre_edif_sidetours'
            ])
            ->where('E.h0cod', $agency)
            ->where('M.TETTOO', $buildingCode)
            ->get()->toArray();

        $buildings = [];
        foreach ($buildingsResponse as $building) {
            $buildings[] = (array) $building;
        }
        return $this->prepareArrayForJson($buildings);
    }

    // Mapear edificios de reservas
    public function mapBuildingsOnReservations()
    {
        $mappedBuildings = 0;

        // Obtener las reservas no procesadas (GHFPROC = '')
        $buildingsUnmapped = $this->from($this->reserveTable)
            ->select('GHTTOO as agency', 'GHEDIG as agency_building_code', 'GHEDI as sidetours_building_code')
            ->where('GHFPROC', '')
            ->groupBy('GHTTOO', 'GHEDIG', 'GHEDI')
            ->get();

        foreach ($buildingsUnmapped as $buildingUnmapped) {
            // Buscar el edificio mapeado
            $buildingMapped = $this->from($this->buildingMapTable)
                ->select('TEEDIS')
                ->where('TEAB', '!=', 'B')
                ->where('TETTOO', $buildingUnmapped->agency)
                ->where('TEEDIG', $buildingUnmapped->agency_building_code)
                ->where('TEEDIS', '!=', $buildingUnmapped->sidetours_building_code)
                ->first();

            // Si no se encuentra el edificio mapeado, continuamos con el siguiente
            if (!$buildingMapped) {
                continue;
            }

            // Actualizamos la reserva con el edificio mapeado
            $this->from($this->reserveTable)
                ->where('GHTTOO', $buildingUnmapped->agency)
                ->where('GHEDIG', $buildingUnmapped->agency_building_code)
                ->where('GHFPROC', '')
                ->where('GHHPROC', '')
                ->update(['GHEDI' => $buildingMapped->TEEDIS]);

            $mappedBuildings++;
        }

        return ['success' => true, 'mappedBuildings' => $mappedBuildings];
    }

    //Desmapear edificios de reservas
    public function unmapBuildingsOnReservations()
    {
        $unmappedBuildings = 0;

        // Obtener las reservas mapeadas (GHEDI != 0, GHFPROC = '', GHHPROC = '')
        $buildingsMapped = $this->from($this->reserveTable)
            ->select('GHTTOO as agency', 'GHEDIG as agency_building_code')
            ->where('GHEDI', '!=', 0)
            ->where('GHFPROC', '')
            ->where('GHHPROC', '')
            ->groupBy('GHTTOO', 'GHEDIG')
            ->get();

        foreach ($buildingsMapped as $buildingMapped) {
            // Verificar si el edificio está mapeado
            $accommodationUnmapped = $this->from($this->buildingMapTable)
                ->select('TEEDIG')
                ->where('TEAB', '!=', 'B')
                ->where('TETTOO', $buildingMapped->agency)
                ->where('TEEDIG', addslashes($buildingMapped->agency_building_code))
                ->first();

            // Si el edificio está mapeado, no se hace nada
            if ($accommodationUnmapped) {
                continue;
            }

            // Si no se encuentra el edificio mapeado, actualizamos la reserva
            $this->from($this->reserveTable)
                ->where('GHTTOO', $buildingMapped->agency)
                ->where('GHEDIG', $buildingMapped->agency_building_code)
                ->where('GHFPROC', '')
                ->where('GHHPROC', '')
                ->update(['GHEDI' => 0]);

            $unmappedBuildings++;
        }

        return ['success' => true, 'unmappedBuildings' => $unmappedBuildings];
    }
    // Obtener edificios por nombre  y oficina 
    public function fetchBuildingsByNameAndOfficeFromAS400(?string $hotelname = null, ?string $office = null, int $limit = 5): array
    {
        $query = DB::connection('odbc')->table('side01f.viest_zn3');

        if (!empty($hotelname)) {
            $query->whereRaw('LOWER(h0nom) LIKE ?', ['%' . strtolower($hotelname) . '%']);
        }

        if (!empty($office)) {
            $query->where('codzon', $office);
        }

        $buildingsResponse = $query->limit($limit)->get()->toArray();

        return $this->prepareArrayForJson($buildingsResponse);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    // Obtener edificios de Sidetours por ID de edificio
    public function fetchSidetoursBuildingsFromAS400(?int $code)
    {
        $query = $this->from($this->viestTable)
            ->select(['H0COD AS BUILDING_CODE', 'H0NOM AS BUILDING_NAME'])
            ->where('H0TIP', '<>', 'B')
            ->where('H0COD', '<', 50000);

        if (!empty($code)) {
            $query->where('H0COD', $code);
        }
        $buildingsResponse = $query->get()->toArray();
        return  $this->prepareArrayForJson($buildingsResponse);
    }

    // Obtener edificios no mapeados por código de agencia
    public function fetchUnamappedAgencyBuildings(int $agency, int|string|null $buildingCode = null, bool $unmapped = false)
    {
        try {
            $query = DB::connection('odbc')->table(env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST') . ' AS RES')
                ->selectRaw('
                    RES.GHEDIG AS BUILDING_CODE,
                    MAX(RES.NOMEDIG) AS BUILDING_NAME,
                    MAX(V.T0DENTO1) AS AGENCY_NAME,
                    MAX(RES.GHTTOO) AS AGENCY_CODE
                ')
                ->join($this->vitoTable . ' AS V', 'V.T0CODTO', '=', 'RES.GHTTOO')
                ->where('V.T0CODTO', $agency);

            if ($buildingCode !== null) {
                $query->where('RES.GHEDIG', $buildingCode);
            }
            if ($unmapped) {
                $query->where('RES.GHEDI', 0);
            }
            $query->groupBy('RES.GHEDIG');

            $buildingsResponse = $query->get();
            $buildingsArray = $buildingsResponse->toArray();

            // Preparar los datos sin conversión
            $preparedData = $this->prepareArrayForJson($buildingsArray);
            $this->buildings = $preparedData;

            return [
                'status' => 'success',
                'raw_data' => $buildingsArray,
                'prepared_data' => $preparedData
            ];
        } catch (\Exception $e) {
            // Devolvemos el error en el response
            return [
                'status' => 'error',
                'message' => 'Error in fetchUnamappedAgencyBuildings: ' . $e->getMessage()
            ];
        }
    }

    // Mapear hotel a un edificio de AS400
    public function mapBuildingsToAS400(
        int $codeAgency,
        int|string $buildingCodeAgency,
        int $buildingCodeSidetours,
        string $systemHub,
        int $userId,
        array $extras
    ): array {
        // Obtener el nombre del edificio
        $fetchResult = $this->fetchUnamappedAgencyBuildings($codeAgency, $buildingCodeAgency);

        // Verificar si la búsqueda falló
        if ($fetchResult['status'] === 'error') {
            return $fetchResult; // Devolver el error directamente
        }

        $agencyBuildingName = $this->buildings[0]['building_name'] ?? '';

        if (empty($agencyBuildingName)) {
            $debugInfo = [
                'warning' => 'No building name found for agency ' . $codeAgency . ' and building ' . $buildingCodeAgency,
                'fetch_result' => $fetchResult
            ];
        } else {
            $debugInfo = [
                'building_name_found' => $agencyBuildingName,
                'fetch_result' => $fetchResult
            ];
        }

        $insertData = [
            'TETTOO'    => $codeAgency,
            'TEEDIG'    => $buildingCodeAgency,
            'TEEDIS'    => $buildingCodeSidetours,
            'NOMHOTT'   => $agencyBuildingName,
            'TESISTEMA' => $systemHub,
            'ID_USUARIO' => $userId,
            'TIMESTAMP' => now()->toDateTimeString(),
        ];

        foreach ($extras as $index => $extra) {
            $eColumn   = 'E' . ($index + 1);
            $cesColumn = 'CES' . ($index + 1);
            $insertData[$eColumn]   = isset($extra['esItem']['value']) ? $extra['esItem']['value'] : '';
            $insertData[$cesColumn] = isset($extra['esCode']) ? $extra['esCode'] : '';
        }

        try {
            $result = DB::connection('odbc_escritura')->table(env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL'))
                ->insert($insertData);

            return [
                'status' => 'success',
                'inserted' => (bool)$result,
                'insert_data' => $insertData,
                'debug_info' => $debugInfo
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error inserting building map: ' . $e->getMessage(),
                'insert_data' => $insertData,
                'debug_info' => $debugInfo
            ];
        }
    }

    public function unmapBuildingsFromAS400(int $agencyCode, string $agencyBuildingCode, int $sidetoursBuildingCode, string $systemHub = 'AS400'): bool
    {
        // Eliminación del mapeo
        $query = DB::connection('odbc')->table(env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL'))
            ->where('TETTOO', '=', $agencyCode)
            ->where('TEEDIG', '=', $agencyBuildingCode);

        if ($systemHub === 'AS400' || $systemHub === 'A') {
            $query->where('TEEDIS', '=', $sidetoursBuildingCode);
        } else {
            $query->where('TEEDIS_BCK', '=', $sidetoursBuildingCode);
        }

        $deleteResult = $query->delete();

        // Actualización de la tabla de reservas
        $updateResult = $this->from($this->reserveTable)
            ->where('GHTTOO', '=', $agencyCode)
            ->where('GHEDIG', '=', $agencyBuildingCode)
            ->where('GHFPROC', '=', '')
            ->update([
                'GHEDI' => ($systemHub === 'AS400' || $systemHub === 'A') ? 0 : 'GHEDI_B'
            ]); // Número de filas actualizadas

        // Retornar true si alguna operación afectó filas
        return $deleteResult > 0 || $updateResult > 0;
    }

    //-----------------------------------------------------------------------------------


}

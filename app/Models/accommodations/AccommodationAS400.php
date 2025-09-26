<?php

namespace App\Models\accommodations;

use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccommodationAS400 extends Model
{
    use FormatTrait;

    protected $connection = 'odbc';
    protected $siacomTable = 'SIDE01F.SIACOM';
    protected $sititeTable = 'sidetarf.sitite';
    protected $mapAcoTable;
    protected $reserveTable;

    public function __construct()
    {
        parent::__construct();
        $this->mapAcoTable = env('DB2_ACCOMMODATION_MAP_TABLE', 'SIDE_INT.MAP_ACO');
        $this->reserveTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
    }
    public function getAccommodation(): array
    {
        return $this->Accommodation;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    // Obtener acomodaciones por nombre de edificio desde la base de datos AS400
    public function fetchAccoByBuildingFromAS400(?string $nameBuilding = null): array
    {
        $query = $this->from($this->siacomTable);
        if (!empty($nameBuilding)) {
            $query->whereRaw('LOWER(H0NOM) LIKE ?', ['%' . strtolower($nameBuilding) . '%']);
        }
        $results = $query->get()->toArray();
        return $this->prepareArrayForJson($results);
    }

    //Obtener acomodaciones por id de edificio
    // public function fetchAccoByBuildingIdFromAS400(?string $idBuilding = null): array
    // {
    //     $query = $this->from($this->siacomTable);
    //     if (!empty($idBuilding)) {
    //         $query->where('H0COD', $idBuilding);
    //     }
    //     $results = $query->get()->toArray();
    //     return $this->prepareArrayForJson($results);
    // }
    public function fetchAccoByBuildingIdFromAS400($idBuilding, $dateIn, $dateOut): array
    {
        $query = $this->from($this->sititeTable . ' as sitite')
            // Primer LEFT JOIN: sitite se une a sitare usando varios campos y una condición extra sobre Tefin
            ->leftJoin('sidetarf.sitare as sitare', function ($join) {
                $join->on('sitite.Tieedi', '=', 'sitare.Teedi')
                    ->on('sitite.Tiecrt', '=', 'sitare.Tecrt')
                    ->whereRaw('sitare.Tefin BETWEEN sitite.TIEFIN AND sitite.TIEFFI');
            })
            // Segundo LEFT JOIN: se une con la tabla de acomodaciones (siacom)
            ->join('side01f.siacom as siacom', function ($join) {
                $join->on('siacom.H0COD', '=', 'sitite.Tieedi')
                    ->on('siacom.ACO1', '=', 'sitare.Teaco');
            })
            // Seleccionamos los campos con las funciones de agregado y alias como en el SQL original
            ->selectRaw('
            siacom.ACO1, 
            siacom.DESAC1,
            MIN(sitite.TIEFFI) AS TIEFFI, 
            MIN(sitite.TIEFIN) AS TIEFIN  
            ');
        //MIN(sitite.tiecom) AS TIECOM, 
        //MIN(sitite.tiecrt) AS TIECRT,
        //siacom.H0COD,
        //MIN(sitite.TIEFFI) AS TIEFFI, 
        //MIN(sitite.TIEFIN) AS TIEFIN      
        // Filtrado por ID de edificio (se utiliza el campo de la tabla sitite, que en el join se relaciona con H0COD)
        if (!empty($idBuilding)) {
            $query->where('sitite.Tieedi', '=', $idBuilding);
        }

        // Filtrado por rango de fechas: se asume que queremos obtener contratos que se solapen con el período [dateIn, dateOut]
        if (!empty($dateIn)) {
            $query->where('sitite.TIEFFI', '>=', $dateIn);
        }
        if (!empty($dateOut)) {
            $query->where('sitite.TIEFIN', '<=', $dateOut);
        }

        // Agrupamos según las columnas indicadas en el SQL original y ordenamos por ACO1
        $query->groupBy('siacom.H0COD', 'siacom.ACO1', 'siacom.DESAC1')
            ->orderBy('siacom.ACO1');

        $accommodationsResponse = $query->get();

        return $this->prepareArrayForJson($accommodationsResponse->toArray());
    }

    //-----------------------------------------------------------------------------------

    // Obtener acomodaciones de Sidetours desde la base de datos AS400
    public function fetchAccommodationsSidetours()
    {
        $query = $this->from($this->siacomTable)->select([
            'H0COD AS sidetours_building_code',
            'H0NOM AS sidetours_building_name',
            'TADU AS total_adults',
            'TNIN AS total_kids',
            'TOTPAX AS total_paxes',
            'ACO1 AS sidetours_accommodation_code',
            'DESAC1 AS sidetours_accommodation_name_es',
            'INGLES AS sidetours_accommodation_name_en',
            'FRANCES AS sidetours_accommodation_name_fr',
            'CATALAN AS sidetours_accommodation_name_ca',
            'ITALIANO AS sidetours_accommodation_name_it',
            'ALEMAN AS sidetours_accommodation_name_de',
        ])
            ->orderBy('H0COD')
            ->orderBy('ACO1');
        $results = $query->get()->toArray();
        return $this->prepareArrayForJson($results);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    // Obtener acomodaciones duplicadas por agencia, código acomodacion de edificio y sistema y periodo de fecha
    public function fetchDuplicateAccommods(
        int $codeAgency,
        int|string $accommodationCodeAgency,
        string $accommodationCodeSidetours,
        int $buildingCodeSidetours,
        string $systemHub = 'A',
        string $startDate,
        string $endDate
    ): array {
        $query = $this->from($this->mapAcoTable)
            ->where('TATTOO', $codeAgency)
            ->where('TASAC', $accommodationCodeSidetours)
            ->where('TASLT', $accommodationCodeAgency)
            ->whereDate('TAFINI', '<=', $endDate)
            ->whereDate('TAFFIN', '>=', $startDate);

        // Ajustar las condiciones según el systemHub
        if ($systemHub == 'A') {
            $query->where('TAEDIS', $buildingCodeSidetours);
        } else {
            $query->where('TAEDIS_BCK', $buildingCodeSidetours);
        }

        $results = $query->get();

        return $this->prepareArrayForJson($results->toArray());
    }

    // Mapear una acomodación
    public function mapAccoToAS400(int $codeAgency, int|string $accommodationCodeAgency, string $accommodationCodeSidetours, int $buildingCodeSidetours, string $accommodationCodeName, string $systemHub, int $userId, string $startDate, string $endDate): array
    {
        try {
            $insert = DB::connection('odbc_escritura')
                ->table(env('DB2_ACCOMMODATION_MAP_TABLE', 'SIDE_INT.MAP_ACO'))
                ->insert([
                    'TATTOO'    => $codeAgency,
                    'TAEDIS'    => $buildingCodeSidetours,
                    'TASAC'     => $accommodationCodeSidetours,
                    'TASLT'     => $accommodationCodeAgency,
                    'TACONAME'  => mb_convert_encoding($accommodationCodeName, 'UTF-8', 'auto'),
                    'TASISTEMA' => $systemHub,
                    'ID_USUARIO' => $userId,
                    'TIMESTAMP'  => now()->toDateTimeString(),
                    'TAFINI'     => $startDate,
                    'TAFFIN'     => $endDate,
                ]);

            if ($insert) {
                return [
                    'success' => true,
                    'message' => 'Acomodación mapeada correctamente.'
                ];
            }

            throw new \Exception('No se pudo insertar el registro en la tabla SIDE_INT.MAP_ACO.');
        } catch (\Exception $e) {
            // Asegurar que el mensaje de error esté en UTF-8
            $errorMessage = mb_convert_encoding($e->getMessage(), 'UTF-8', 'auto');
            return [
                'success' => false,
                'message' => 'Error al mapear la acomodación: ' . $errorMessage,

            ];
        }
    }
    //Mapear acomodaciones de reservas
    public function mapAccommodationsOnReservations()
    {
        $mappedAccommodations = 0;

        // Obtener los alojamientos no mapeados 
        $accommodationsUnmapped = $this->from($this->reserveTable)
            ->select('GHTTOO as agency', 'GHEDIG as agency_building_code', 'GHEDI as sidetours_building_code', 'GHACOG as agency_accommodation_code', 'GHACOM as sidetours_accommodation_code')
            ->where('GHEDI', '!=', 0)
            ->where('GHACOG', '!=', '')
            ->where('GHACOM', '=', '')
            ->where('GHFPROC', '=', '')
            ->groupBy('GHTTOO', 'GHEDIG', 'GHEDI', 'GHACOG', 'GHACOM')
            ->get();

        // Iterar sobre cada alojamiento no mapeado
        foreach ($accommodationsUnmapped as $accommodationUnmapped) {
            $accommodationMapped = $this->from($this->mapAcoTable)
                ->select('TASAC')
                ->where('TAAB', '!=', 'B')
                ->where('TASAC', '!=', '')
                ->where('TATTOO', '=', $accommodationUnmapped->agency)
                ->where('TAEDIS', '=', $accommodationUnmapped->sidetours_building_code)
                ->where('TASLT', '=', trim($accommodationUnmapped->agency_accommodation_code))
                ->first();

            // Si no se encuentra alojamiento mapeado, continuar con el siguiente
            if (!$accommodationMapped) {
                continue;
            }

            // Actualizar la tabla de reservas con el alojamiento mapeado
            $this->from($this->reserveTable)
                ->where('GHTTOO', '=', $accommodationUnmapped->agency)
                ->where('GHACOG', '=', $accommodationUnmapped->agency_accommodation_code)
                ->where('GHFPROC', '=', '')
                ->update(['GHACOM' => $accommodationMapped->TASAC]);

            $mappedAccommodations++;
        }
        return ['success' => true, 'mappedAccommodations' => $mappedAccommodations];
    }

    // Desmapear acomodaciones de reservas
    public function unmapAccommodationsOnReservations()
    {
        $unmappedAccommodations = 0;

        // Obtener las reservas mapeadas
        $accommodationsMapped = $this->from($this->reserveTable)
            ->select('GHTTOO as agency', 'GHACOG as agency_accommodation_code', 'GHEDI as sidetours_building_code', 'GHACOM as sidetours_accommodation_code')
            ->where('GHEDI', '!=', 0)
            ->where('GHACOG', '!=', '')
            ->where('GHACOM', '!=', '')
            ->where('GHFPROC', '=', '')
            ->where('GHHPROC', '=', '')
            ->groupBy('GHTTOO', 'GHEDIG', 'GHEDI', 'GHACOG', 'GHACOM')
            ->get();

        foreach ($accommodationsMapped as $accommodationMapped) {
            // Verificar si el alojamiento está mapeado
            $accommodationUnmapped = $this->from($this->mapAcoTable)
                ->select('TASAC')
                ->where('TAAB', '!=', 'B')
                ->where('TATTOO', '=', $accommodationMapped->agency)
                ->where('TAEDIS', '=', $accommodationMapped->sidetours_building_code)
                ->where('TASLT', '=', $accommodationMapped->agency_accommodation_code)
                ->where('TASAC', '=', $accommodationMapped->sidetours_accommodation_code)
                ->first();

            // Si el alojamiento no está mapeado, continuar
            if ($accommodationUnmapped) {
                continue;
            }

            // Actualizar la reserva desmarcando el alojamiento
            $this->from($this->reserveTable)
                ->where('GHTTOO', '=', $accommodationMapped->agency)
                ->where('GHACOG', '=', $accommodationMapped->agency_accommodation_code)
                ->where('GHACOM', '=', $accommodationMapped->sidetours_accommodation_code)
                ->where('GHFPROC', '=', '')
                ->where('GHHPROC', '=', '')
                ->update(['GHACOM' => '']);

            $unmappedAccommodations++;
        }

        return ['success' => true, 'unmappedAccommodations' => $unmappedAccommodations];
    }

    // Obtener acomodaciones de Sidetours
    public function fetchSidetoursAcco(): array
    {
        $query = $this->from($this->siacomTable)
            ->select([
                'H0COD AS SIDETOURS_BUILDING_CODE',
                'H0NOM AS SIDETOURS_BUILDING_NAME',
                'TADU AS TOTAL_ADULTS',
                'TNIN AS TOTAL_KIDS',
                'TOTPAX AS TOTAL_PAXES',
                'ACO1 AS SIDETOURS_ACCOMMODATION_CODE',
                'DESAC1 AS SIDETOURS_ACCOMMODATION_NAME_ES',
                'INGLES AS SIDETOURS_ACCOMMODATION_NAME_EN',
                'FRANCES AS SIDETOURS_ACCOMMODATION_NAME_FR',
                'CATALAN AS SIDETOURS_ACCOMMODATION_NAME_CA',
                'ITALIANO AS SIDETOURS_ACCOMMODATION_NAME_IT',
                'ALEMAN AS SIDETOURS_ACCOMMODATION_NAME_DE',
            ])
            ->orderBy('H0COD')
            ->orderBy('ACO1');

        $Accommodation = $query->get()->toArray();

        return $this->Accommodation =  $this->prepareArrayForJson($Accommodation);
    }

    // Desmapear una acomodación
    public function unmapAccoFromAS400(int $agencyCode, string $agencyAccommodationCode, string $sidetoursAccommodationCode, int $sidetoursBuildingCode, string $systemHub = 'AS400'): bool
    {
        $query = DB::connection('odbc')->table(env('DB2_ACCOMMODATION_MAP_TABLE', 'SIDE_INT.MAP_ACO'))
            ->where('TATTOO', $agencyCode)
            ->where('TASLT', $agencyAccommodationCode);

        // Selección de la columna correcta dependiendo del valor de $systemHub
        if ($systemHub === 'AS400' || $systemHub === 'A') {
            // Para 'AS400' o 'A', usamos 'TASAC' y 'TAEDIS'
            $query->where('TASAC', $sidetoursAccommodationCode)
                ->where('TAEDIS', $sidetoursBuildingCode);
        } else {
            // Para 'BACKNET' o 'B', usamos 'TASACBCK' y 'TAEDIS_BCK'
            $query->where('TASACBCK', $sidetoursAccommodationCode)
                ->where('TAEDIS_BCK', $sidetoursBuildingCode);
        }

        // Eliminar el mapeo y devolver true si afectó registros
        return $query->delete() > 0;
    }
    //-----------------------------------------------------------------------------------

}

<?php

namespace App\Models\reservations;

use App\Models\offices\Office;
use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReserveGroup extends Model
{
    use FormatTrait;
    protected $reserveTable;


    public function __construct()
    {
        parent::__construct();
        $this->reserveTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
    }
    public function getReservations(): array
    {
        return $this->Reservations;
    }


    public function fetchReservationsByReference(string $externalReference)
    {
        $arResponse = [];

        // Primero se busca en la tabla especial `REFS_INTEGRACIONES` fuera de `recep_st`
        $reservations = DB::connection('odbc')
            ->table('SIDE_INT.REFS_INTEGRACIONES')
            ->selectRaw(
                "DISTINCT
                    ORIGEN AS FILE,
                    LLEGADA AS BATCH_DATE,
                    '' AS AGENCY_CODE,
                    NOMTO AS AGENCY_NAME,
                    NOMEDI AS SIDETOURS_BUILDING_OFFICE,
                    NOMEDI AS SIDETOURS_BUILDING_OFFICE_NAME,
                    'A' AS SYSTEM_HUB,
                    '' AS STATUS_REFERENCE,
                    REFTO AS EXTERNAL_REFERENCE,
                    REFSIDE AS RESERVATION_REFERENCE_SIDETOURS,
                    '' AS EXTERNAL_BUILDING_CODE,
                    '' AS SIDETOURS_BUILDING_CODE,
                    NOMEDI AS EXTERNAL_BUILDING_NAME,
                    NOMEDI AS SIDETOURS_BUILDING_NAME,
                    '' AS EXTERNAL_ACCOMODS_CODE,
                    '' AS SIDETOURS_ACCOMODS_CODE,
                    '' AS EXTERNAL_REGIMES,
                    '' AS SIDETOURS_REGIMES,
                    '' AS AGENCY_BUY_PRICE,
                    '' AS SIDETOURS_SELL_PRICE,
                    '' AS SIDETOURS_RESERVATION_LINE,
                    '' AS RESERVATION_ARRIVAL_DATE,
                    '' AS RESERVATION_DEPARTURE_DATE,
                    '' AS PAX_TOTAL,
                    '' AS IS_SUCCESS,
                    '' AS MAPPED_STATUS"
            )
            ->where('ORIGEN', '<>', 'recep_st')
            ->where(function ($query) use ($externalReference) {
                $query->where('REFTO', 'like', "%$externalReference%")
                    ->orWhere('REFSIDE', 'like', "%$externalReference%");
            })
            ->get();

        // Convertir el resultado a un array en minúsculas
        foreach ($reservations as $b) {
            $b = array_change_key_case((array) $b, CASE_LOWER);
            $arResponse[] = $b;
        }

        // Buscar reservas en `197_reservas` y unirse con las tablas correspondientes
        $backnetReservations = DB::connection('backnet')
            ->table('197_reservas AS rese')
            ->join('197_agencies AS agen', 'agen.id_agencia', '=', 'rese.id_agencia')
            ->join('197_edificios AS edif', 'edif.id_edificio', '=', 'rese.id_edificio')
            ->selectRaw(
                "'backnet' AS file,
                rese.reserva_datai AS batch_date,
                rese.id_agencia AS agency_code,
                agen.agencia_nom AS agency_name,
                '' AS sidetours_building_office,
                edif.edificio_nom AS sidetours_building_office_name,
                'B' AS system_hub,
                '' AS status_reference,
                '0' AS external_reference,
                rese.reserva_localizador_side AS reservation_reference_sidetours,
                '' AS external_building_code,
                '' AS sidetours_building_code,
                edif.edificio_nom AS external_building_name,
                edif.edificio_nom AS sidetours_building_name,
                '' AS external_accomods_code,
                '' AS sidetours_accomods_code,
                '' AS external_regimes,
                '' AS sidetours_regimes,
                '' AS agency_buy_price,
                '' AS sidetours_sell_price,
                '' AS sidetours_reservation_line,
                '' AS reservation_arrival_date,
                '' AS reservation_departure_date,
                '' AS pax_total,
                '' AS is_success,
                '' AS mapped_status"
            )
            ->where('rese.reserva_activa', '=', 1)
            ->whereRaw("rese.reserva_localizador_side like '%$externalReference%'")
            ->get();

        foreach ($backnetReservations as $b) {
            $arResponse[] = (array) $b;
        }

        // Buscar reservas en `recep_st`
        $recepStReservations = DB::connection('odbc')
            ->table(env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST') . ' AS recep_st')
            ->leftJoin('SIDE01F.VIEST_ZN23', 'H0COD', '=', 'GHEDI')
            ->leftJoin('SIDE01F.VITO', 'T0CODTO', '=', 'GHTTOO')
            ->selectRaw(
                "'recep_st' AS FILE,
                FECHALOTE AS BATCH_DATE,
                GHTTOO AS AGENCY_CODE,
                CASE WHEN SISTEMA = 'B' THEN 'PPP' ELSE T0DENTO1 END AS AGENCY_NAME,
                CASE WHEN SISTEMA = 'B' THEN NULL ELSE HNOFI END AS SIDETOURS_BUILDING_OFFICE,
                CASE WHEN SISTEMA = 'B' THEN NULL ELSE ZONA_ESTA END AS SIDETOURS_BUILDING_OFFICE_NAME,
                SISTEMA AS SYSTEM_HUB,
                GHAB AS STATUS_REFERENCE,
                GHIDNU AS EXTERNAL_REFERENCE,
                GHREFS AS RESERVATION_REFERENCE_SIDETOURS,
                GHEDIG AS EXTERNAL_BUILDING_CODE,
                CASE WHEN SISTEMA = 'B' THEN GHEDI_B ELSE GHEDI END AS SIDETOURS_BUILDING_CODE,
                NOMEDIG AS EXTERNAL_BUILDING_NAME,
                CASE WHEN SISTEMA = 'B' THEN '???' ELSE H0NOM END AS SIDETOURS_BUILDING_NAME,
                GHACOG AS EXTERNAL_ACCOMODS_CODE,
                CASE WHEN SISTEMA = 'B' THEN GHACOM_B ELSE GHACOM END AS SIDETOURS_ACCOMODS_CODE,
                GHREGG AS EXTERNAL_REGIMES,
                GHREGI AS SIDETOURS_REGIMES,
                GHVALR AS AGENCY_BUY_PRICE,
                SIDEFAC.VALREF_TL(GHREFS, GHLINE) AS SIDETOURS_SELL_PRICE,
                GHLINE AS SIDETOURS_RESERVATION_LINE,
                GHFHLL AS RESERVATION_ARRIVAL_DATE,
                GHFHSA AS RESERVATION_DEPARTURE_DATE,
                CASE WHEN GHTPAX = 0 THEN GHPAX1 + GHPAX2 + GHPAX3 + GHPAX4 + GHPAX5 + GHPAX6 + GHPAX7 + GHPAX8 + GHPAX9 + GHPAX10 ELSE GHTPAX * (GHPAX1 + GHPAX2 + GHPAX3 + GHPAX4 + GHPAX5 + GHPAX6 + GHPAX7 + GHPAX8 + GHPAX9 + GHPAX10) END AS PAX_TOTAL,
                CASE WHEN GHFPROC <> '' THEN 1 ELSE 0 END AS IS_SUCCESS,
                CASE WHEN SISTEMA= 'A' AND (GHEDI = 0 OR GHACOM = '' OR GHREGI = '') THEN 'SIN MAPEAR (PEND.)' WHEN SISTEMA= 'B' AND (GHEDI_B = 0 OR GHACOM_B = '' OR GHREGI = '') THEN 'SIN MAPEAR (PEND.)' ELSE 'MAPEO OK' END AS MAPPED_STATUS"
            )
            ->where(function ($query) use ($externalReference) {
                $query->where('GHIDNU', 'like', "%$externalReference%")
                    ->orWhere('GHREFS', 'like', "%$externalReference%");
            })
            ->orderBy('GHFPROC', 'ASC')
            ->get();

        foreach ($recepStReservations as $b) {
            // Verificación y actualización del nombre del edificio si es necesario
            if ($b->sidetours_building_name == '???' && isset($b->sidetours_building_code)) {
                $agencyBaknetResponse = DB::connection('backnet')
                    ->table('197_edificios AS edif')
                    ->join('197_zonas AS zona', 'zona.id_zona', '=', 'edif.id_zona')
                    ->join('197_destinos AS dest', 'dest.id_destino', '=', 'zona.id_destino')
                    ->join('oficina_facturacion AS ofic', 'ofic.id_oficina', '=', 'dest.oficina_fac')
                    ->select('edif.edificio_nom', 'ofic.id_oficina', 'ofic.oficina_code')
                    ->where('edif.id_edificio', $b->sidetours_building_code)
                    ->first();

                if (!empty($agencyBaknetResponse)) {

                    $newBuildingName = preg_replace("/['\"`.,]/", ' ', $agencyBaknetResponse[0]->edificio_nom);
                    $b->sidetours_building_name = $newBuildingName;
                    $b->sidetours_building_office = $agencyBaknetResponse[0]->id_oficina;
                    $b->sidetours_building_office_name = $agencyBaknetResponse[0]->oficina_code;
                }
            }
            // AGENCY_CODE
            if ($b->agency_name === 'PPP') {
                // Usar Eloquent para consultar la agencia en la conexión 'backnet'
                $agencyBaknetResponse = DB::connection('backnet')
                    ->table('97_agencies')
                    ->where('id_agencia', $b->agency_code)
                    ->first(['agencia_nom']); // Obtener solo el campo agencia_nom

                if ($agencyBaknetResponse) {
                    $b->agency_name = $agencyBaknetResponse->agencia_nom;
                }
            }

            $arResponse[] = (array) $b;
        }

        return $this->prepareArrayForJson($arResponse);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    // Obtener reservas por código de agencia y fechas de proceso
    public function fetchReservationsByAgencyAndProcessDate(int $agencyCode, string $dateFrom, string $dateTo, int $office = -1): array
    {
        // Obtener el array de oficinas
        $ar_office = Office::getOfficeArray($office);
        // Obtener el array de oficinas backnet
        $ar_office_backnet = Office::getOfficeBacknetArray($office);

        // Construcción de la consulta SQL base
        $query = DB::connection('odbc')->table($this->reserveTable)
            ->selectRaw("
                GHTTOO AS agency_code,
                CASE WHEN SISTEMA = 'B' THEN NULL ELSE HNOFI END AS sidetours_building_office,
                CASE WHEN SISTEMA = 'B' THEN NULL ELSE ZONA_ESTA END AS sidetours_building_office_name,
                SISTEMA AS system_hub,
                GHAB AS status_reference,
                GHIDNU AS external_reference,
                GHREFS AS reservation_reference_sidetours,
                GHEDIG AS external_building_code,
                CASE WHEN SISTEMA = 'B' THEN GHEDI_B ELSE GHEDI END AS sidetours_building_code,
                NOMEDIG AS external_building_name,
                CASE WHEN SISTEMA = 'B' THEN '???' ELSE H0NOM END AS sidetours_building_name,
                GHACOG AS external_accomods_code,
                CASE WHEN SISTEMA = 'B' THEN GHACOM_B ELSE GHACOM END AS sidetours_accomods_code,
                GHREGG AS external_regimes,
                GHREGI AS sidetours_regimes,
                GHVALR AS agency_buy_price,
                SIDEFAC.VALREF_TL(GHREFS, GHLINE) AS sidetours_sell_price,
                GHLINE AS sidetours_reservation_line,
                GHFHLL AS reservation_arrival_date,
                GHFHSA AS reservation_departure_date,
                CASE
                    WHEN GHTPAX = 0 THEN GHPAX1 + GHPAX2 + GHPAX3 + GHPAX4 + GHPAX5 + GHPAX6 + GHPAX7 + GHPAX8 + GHPAX9 + GHPAX10
                    ELSE GHTPAX * (GHPAX1 + GHPAX2 + GHPAX3 + GHPAX4 + GHPAX5 + GHPAX6 + GHPAX7 + GHPAX8 + GHPAX9 + GHPAX10)
                END AS pax_total,
                CASE WHEN GHFPROC <> '' THEN 1 ELSE 0 END AS is_success,
                CASE
                    WHEN SISTEMA= 'A' AND (GHEDI = 0 OR GHACOM = '' OR GHREGI = '') THEN 'SIN MAPEAR (PEND.)'
                    WHEN SISTEMA= 'B' AND (GHEDI_B = 0 OR GHACOM_B = '' OR GHREGI = '') THEN 'SIN MAPEAR (PEND.)'
                    ELSE 'MAPEO OK'
                END AS mapped_status
            ")
            ->leftJoin('SIDE01F.VIEST_ZN23', 'H0COD', '=', 'GHEDI')
            ->where('GHTTOO', $agencyCode)
            ->whereRaw("CASE WHEN FECHALOTE='' THEN GHFECH ELSE FECHALOTE END BETWEEN ? AND ?", [$dateFrom, $dateTo]);

        // Filtro adicional si se especifica una oficina
        if ($ar_office[0] > 0) {
            $query->where(function ($subquery) use ($ar_office) {
                $subquery->where(function ($query) use ($ar_office) {
                    $query->where('SISTEMA', 'A')
                        ->whereIn('HNOFI', $ar_office)
                        ->orWhereNull('HNOFI');
                })->orWhere('SISTEMA', '<>', 'A');
            });
        }

        $query->orderBy('GHFPROC', 'asc');

        $reservations = $query->get();

        $arResponse = [];
        foreach ($reservations as $b) {
            // Actualización de nombres de edificios
            if ($b->sidetours_building_name === '???' && isset($b->sidetours_building_code)) {
                $buildingQuery = DB::connection('backnet')->table('197_edificios as edif')
                    ->join('197_zonas as zona', 'zona.id_zona', '=', 'edif.id_zona')
                    ->join('197_destinos as dest', 'dest.id_destino', '=', 'zona.id_destino')
                    ->join('oficina_facturacion as ofic', 'ofic.id_oficina', '=', 'dest.oficina_fac')
                    ->select('edif.edificio_nom', 'ofic.id_oficina', 'ofic.oficina_code')
                    ->where('id_edificio', $b->sidetours_building_code)
                    ->first();

                if ($buildingQuery) {
                    $b->sidetours_building_name = preg_replace("/['\"`.,]/", ' ', $buildingQuery->edificio_nom);
                    $b->sidetours_building_office = $buildingQuery->id_oficina;
                    $b->sidetours_building_office_name = $buildingQuery->oficina_code;
                }
            }

            // Filtrado de oficinas
            if (in_array($b->sidetours_building_office, $ar_office_backnet) || $ar_office[0] == -1 || !$b->sidetours_building_office) {
                $arResponse[] = (array)$b;
            }
        }

        // Preparación del array para formato JSON
        return $this->Reservations = $this->prepareArrayForJson($arResponse);
    }

    // Obtener reservas por fechas de proceso
    public function fetchReservationsByProcessDate(string $dateFrom, string $dateTo): array
    {
        $table = $this->reserveTable;

        // Consulta base para las reservas
        $baseQuery = "
            SELECT
                GHTTOO AS AGENCY_CODE,
                SISTEMA AS SYSTEM_HUB,
                {AGENCY_NAME} AS AGENCY_NAME,
                SUM(GHVALR) AS AGENCY_BUY_PRICE,
                SUM(SIDEFAC.VALREF_TL (GHREFS, GHLINE)) AS SIDETOURS_SELL_PRICE,
                SUM(CASE WHEN GHFPROC = '' THEN 1 ELSE 0 END) AS RESERVATIONS_PENDING,
                SUM(CASE WHEN GHFPROC <> '' THEN 1 ELSE 0 END) AS RESERVATIONS_SUCCESS,
                COUNT(GHREFS || GHLINE) AS RESERVATIONS_COUNT
            FROM {$table}
            LEFT JOIN SIDE01F.VITO ON T0CODTO = GHTTOO
            WHERE
                CASE WHEN FECHALOTE = '' THEN GHFECH ELSE FECHALOTE END BETWEEN ? AND ? 
                AND SISTEMA = ?
            GROUP BY GHTTOO, SISTEMA
            ORDER BY GHTTOO ASC
        ";

        // Consultas específicas para sistemas A y B
        $queryA = str_replace('{AGENCY_NAME}', 'MAX(T0DENTO1)', $baseQuery);
        $queryB = str_replace('{AGENCY_NAME}', "'XXX'", $baseQuery);

        $reservations = DB::connection('odbc')->select($queryA, [$dateFrom, $dateTo, 'A']);
        $reservationsBack = DB::connection('odbc')->select($queryB, [$dateFrom, $dateTo, 'B']);

        // Procesar las reservas del sistema B para obtener los nombres de agencia
        $reservationsBack = array_map(function ($agency) {
            if ($agency->agency_name === "XXX") {
                $agencyNameQuery = "SELECT agencia_nom FROM 197_agencies WHERE id_agencia = ? LIMIT 1";
                $agencyData = DB::connection('backnet')->select($agencyNameQuery, [$agency->agency_code]);

                if (!empty($agencyData)) {
                    $agency->agency_name = $agencyData[0]->agencia_nom;
                }
            }
            return (array) $agency;
        }, $reservationsBack);

        // Combinar las reservas de ambos sistemas
        $allReservations = array_merge($reservations, $reservationsBack);

        // Preparar el array para el formato JSON
        return $this->Reservations = $this->prepareArrayForJson($allReservations);
    }
    //-----------------------------------------------------------------------------------





}

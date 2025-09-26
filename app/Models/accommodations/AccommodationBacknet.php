<?php

namespace App\Models\accommodations;

use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Fetch all accommodations by building name from Backnet.
 *
 * @param string|null $nameBuilding The name of the building to filter by (optional).
 * @return array The list of accommodations.
 */

class AccommodationBacknet extends Model
{
    protected $connection = 'backnet';
    protected $tableAccommod = '197_acomod';
    protected $vw_acomodsTable = 'vw_acomods_idi';
    protected $accommodationMapTable;
    use FormatTrait;

    public function __construct()
    {
        parent::__construct();
        $this->accommodationMapTable = env('DB2_ACCOMMODATION_MAP_TABLE', 'SIDE_INT.MAP_ACO');
    }

    //---------------------------------- STOPSALES 2.0 ----------------------------------

    // Obtener alojamientos por edificio desde la base de datos backnet
    public function fetchAccoByBuildingFromBacknet(string|null $nameBuilding): array
    {
        $query = $this->from($this->tableAccommod . ' as a')
            ->join('197_edificios as e', 'e.id_edificio', '=', 'a.id_edificio')
            ->join('197_tipoacomodaciones as ta', 'a.id_tipoacomodacion', '=', 'ta.id_tipoacomodacion');

        // Se filtra la consulta por un nombre de edificio
        if (!empty($nameBuilding)) {
            $query->whereRaw('LOWER(e.edificio_nom) LIKE ?', ['%' . strtolower($nameBuilding) . '%']);
        }

        $accommodationsResponse = $query->select([
            'a.*', // Selecciona todos los campos de alojamientos
            'ta.tipoacomodacion_nombre',
        ])
            ->get();
        return $accommodationsResponse->toArray();
    }

    //  Obtener acomodaciones por id edificio esta origunal
    // public function fetchAccoByBuildingIdFromBacknet(?string $idBuilding = null): array
    // {
    //     $query = $this->from($this->tableAccommod);
    //     if (!empty($idBuilding)) {
    //         $query->where('id_edificio', $idBuilding);
    //     }
    //     $results = $query->get()->toArray();
    //     return $results;
    // }

    public function fetchAccoByBuildingIdFromBacknet($idBuilding, $dateIn, $dateOut): array
    {
        $query = $this->from($this->tableAccommod, 'a')
            ->join('197_acomods_contrato as ac', 'a.id_acomod', '=', 'ac.id_acomod')
            ->join('197_contratos_compra as cc', 'ac.id_contrato_compra', '=', 'cc.id_contrato_compra')
            ->leftJoin('197_acomod_des as ad', function ($join) {
                $join->on('a.id_acomod', '=', 'ad.id_acomod')
                    ->where('ad.id_idioma', '=', 2);
            })
            ->distinct()
            ->selectRaw('a.id_acomod, a.acomod_des, a.acomod_cod, COALESCE(ad.descripcion, a.acomod_des) as descripcion');

        // Se filtra por el ID del edificio
        $query->where('a.id_edificio', $idBuilding);

        // Se filtra para que el contrato cubra el rango de fechas proporcionado:
        // El contrato debe haber iniciado en o antes de la fecha de inicio ($dateIn)
        // y finalizar en o después de la fecha de fin ($dateOut)
        $query->where('cc.contrato_datai', '<=', $dateIn)
            ->where('cc.contrato_dataf', '>=', $dateOut)
            ->where('cc.contrato_borrado', 0)
            ->where('cc.contrato_activo', 1)
            ->where('cc.editable_extranet', 0);

        return $query->get()->toArray();
    }
    // public function fetchAccoByBuildingIdFromBacknet($idBuilding, $dateIn,  $dateOut): array
    // {
    //     $query = $this->from($this->tableAccommod . ' as a')
    //         ->join('197_edificios as e', 'a.id_edificio', '=', 'e.id_edificio')
    //         ->join('197_acomods_contrato as ac', 'a.id_acomod', '=', 'ac.id_acomod')
    //         ->join('197_contratos_compra as cc', 'ac.id_contrato_compra', '=', 'cc.id_contrato_compra')
    //         ->select('a.acomod_cod', 'a.acomod_des');

    //     // Filtro por ID del edificio
    //     if (!empty($idBuilding)) {
    //         $query->where('e.id_edificio', $idBuilding);
    //     }

    //     // Filtro por rango de fechas
    //     if (!empty($dateIn) && !empty($dateOut)) {
    //         $query->whereDate('cc.contrato_datai', '<=', $dateOut)
    //             ->whereDate('cc.contrato_dataf', '>=', $dateIn);
    //     }

    //     $results = $query->get()->toArray();
    //     return $results;
    // }


    //-----------------------------------------------------------------------------------
    //---------------------------------- INTEGRACIONES ----------------------------------

    // Mapear una acomodación en Backnet
    public function mapAccoToBacknet(int $codeAgency, int|string $accommodationCodeAgency, string $accommodationCodeSidetours, int $buildingCodeSidetours, string $accommodationCodeName, string $systemHub, int $userId, string $startDate, string $endDate): bool
    {
        // Realizar la inserción en la base de datos
        $insert = DB::connection('odbc')->table(env('DB2_ACCOMMODATION_MAP_TABLE', 'SIDE_INT.MAP_ACO'))
            ->insert([
                'TATTOO' => $codeAgency,
                'TAEDIS_BCK' => $buildingCodeSidetours,
                'TASACBCK' => $accommodationCodeSidetours,
                'TASLT' => $accommodationCodeAgency,
                'TACONAME' => $accommodationCodeName,
                'TASISTEMA' => $systemHub,
                'ID_USUARIO' => $userId,
                'TIMESTAMP' => now()->toDateTimeString(),
                'TAFINI' => $startDate,
                'TAFFIN' => $endDate
            ]);

        return $insert;
    }

    // Obtener acomodaciones de Sidetours Backnet por ID de edificio y agencia
    public function fetchAccoByBuildingidAgencyid(int $buildingCode = 0, int $agencyCode = 0)
    {
        // Construcción de la consulta base
        $query = $this->from($this->vw_acomodsTable . ' as acom')
            ->selectRaw(
                "DISTINCT ? AS hotel, acom.id_acomod AS id, CONCAT(acomod_cod, ' - ', nombre_acomod ) AS name",
                [$buildingCode]
            )
            ->join('197_contratos_compra AS coco', 'coco.id_producto', '=', 'acom.id_edificio')
            ->join('197_periodos AS peri', 'peri.id_contrato_compra', '=', 'coco.id_contrato_compra')
            ->join('197_ocupreuorig AS ocup', 'ocup.id_periodo', '=', 'peri.id_periodo')
            ->where('coco.contrato_activo', 1)
            ->where('contrato_dataf', '>=', now())
            ->where('acom.de_extranet', 0)
            ->where('acom.acomod_adults', '>', 0)
            ->where('acom.acomod_activa', 1)
            ->where('acom.id_idioma', 2);

        // Si se proporciona agencyCode, añadir los joins específicos y el orderBy
        if ($agencyCode !== 0) {
            $query->join('vw_acomods_contrato AS acco', function ($join) {
                $join->on('acco.id_acomod', '=', 'acom.id_acomod')
                    ->on('acco.id_contrato_compra', '=', 'coco.id_contrato_compra');
            })
                ->join('197_tarifas AS tari', 'tari.id_contrato_compra', '=', 'coco.id_contrato_compra')
                ->join('197_agencies AS agen', 'agen.id_tipotar', '=', 'tari.id_tipotarifa')
                ->where('agen.id_agencia', $agencyCode)
                ->orderBy('acco.orden'); // SOLO se aplica cuando agencyCode !== 0
        }

        // Si se proporciona buildingCode, añadir condición
        if ($buildingCode !== 0) {
            $query->where('acom.id_edificio', $buildingCode);
        }

        $accommodations = $query->get()->toArray();
        return $this->prepareArrayForJson($accommodations);
    }

    //------------------------------------------------------------------------------------
}

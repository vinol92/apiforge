<?php

namespace App\Models\buildings;

use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BuildingBacknet extends Model
{
    use FormatTrait;
    protected $connection = 'backnet';
    protected $buildingTable = '197_edificios';
    protected $viestTable = 'SIDE01F.VIEST';
    protected $buildingTable_ext = 'vw_edificios_ext';
    protected $buildingTableAS;
    //protected array $buildings = [];

    public function __construct()
    {
        parent::__construct();
        $this->buildingTableAS = env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL');
    }

    public function getBuildings(): array
    {
        return $this->buildings;
    }
    //---------------------------------- STOPSALES 2.0 ---------------------------------

    // Obtener los edificios por oficina desde la base de datos backnet
    public function fetchBuildingsByOfficeFromBacknet(string $office): array
    {
        $query = $this->from($this->buildingTable . ' AS e') // 197_edificios
            ->join('197_contratos_compra AS coco', function ($join) {
                $join->on('e.id_edificio', '=', 'coco.id_producto')
                    ->where('coco.contrato_activo', '=', 1)
                    ->where('coco.editable_extranet', '=', 0)
                    ->where('coco.contrato_borrado', '=', 0)
                    ->where('e.edificio_publicar', "=", 1)
                    ->where('coco.contrato_dataf', '>', '2025-01-01'); // Fecha estática según la consulta SQL original
            })
            ->leftJoin('197_zonas AS zona', 'zona.id_zona', '=', 'e.id_zona')
            ->leftJoin('197_destinos AS dest', 'dest.id_destino', '=', 'zona.id_destino')
            ->join('oficina_facturacion AS ofic', 'dest.oficina_fac', '=', 'ofic.id_oficina') // INNER JOIN con oficina_facturacion
            //->whereNotIn('ofic.oficina_code', ['MAH', 'INT', 'PMI', 'CAN', 'IBZ']) // Filtrado de oficina_code
            ->groupBy([
                'e.id_edificio',
                'e.edificio_nom',
                'ofic.oficina_code'
            ])
            ->select([
                'e.id_edificio',
                'e.edificio_nom',
                'ofic.oficina_code', // Ahora usamos ofic.oficina_code
            ]);

        // Filtrar por oficina si es proporcionada
        if (!empty($office)) {
            if ($office === 'AGP') {
                $query->whereNotIn('ofic.oficina_code', ['MAH', 'INT', 'PMI', 'CAN', 'IBZ']);
            } else {
                $query->where('ofic.oficina_code', $office);
            }
        }

        $buildingsResponse = $query->get();
        return $buildingsResponse->toArray();
    }

    //-----------------------------------------------------------------------------------

    // Obtener todos los edificios por ciudad desde la base de datos 'backnet'
    public function fetchBuildingsByCityFromBacknet(?string $city = null): array
    {
        $query = $this->from($this->buildingTable);

        if (!empty($city)) {
            $query->whereRaw('LOWER(edificio_ciudad) LIKE ?', ['%' . strtolower($city) . '%']);
        }

        $buildingsResponse = $query->get();
        return $buildingsResponse->toArray();
    }


    // Obtener edificios por id de edificios
    public function fetchBuildingByIdFromBacknet(int $buildingId): array
    {
        $query = $this->from($this->buildingTable)
            ->where('id_edificio', $buildingId);
        $results = $query->get()->toArray();
        return $results;
    }
    //Obtener edificios por nombre y oficina
    public function fetchBuildingsByNameAndOfficeFromBacknet(?string $hotelname = null, ?string $office = null, int $limit = 5): array
    {
        $query = $this->from($this->buildingTable_ext . ' AS e')
            ->select([
                'e.id_edificio',
                'e.edificio_nom',
                'e.edificio_dir',
                'e.edificio_email',
                'e.destino_nom',
                'e.zona_nom',
                'e.pais_nom',
                'e.edificio_latitud',
                'e.edificio_longitud',
                'e.id_destino',
                'e.id_zona',
                'e.id_pais',
                'e.oficina_code',
            ]);

        if (!empty($hotelname)) {
            $query->whereRaw('LOWER(e.edificio_nom) LIKE ?', ['%' . strtolower($hotelname) . '%']);
        }

        if (!empty($office)) {
            $query->where('e.oficina_code', $office);
        }

        $buildingsResponse = $query->limit($limit)->get()->toArray();

        return $this->prepareArrayForJson($buildingsResponse);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    // Obtener edificios de Sidetours Backnet por ID de edificio
    public function fetchSidetousBuildingsBacknet(int|null $code)
    {
        $sideBuildingsQuery = DB::connection('odbc')->table($this->viestTable)
            ->where('H0TIP', '<>', 'B')
            ->where('H0COD', '<', 50000);

        if (!empty($code)) {
            $sideBuildingsQuery->where('H0COD', $code);
        }

        $sideBuildings = $sideBuildingsQuery->select('H0COD as building_code', 'H0NOM as building_name')->get();
        $backnetBuildingsQuery = $this->from($this->buildingTable)
            ->where('edificio_publicar', 1);

        if (!empty($code)) {
            $backnetBuildingsQuery->where('id_edificio', $code);
        }
        $backnetBuildings = $backnetBuildingsQuery->select('id_edificio as building_code', 'edificio_nom as building_name')->get();
        $buildingsResponse = $sideBuildings->merge($backnetBuildings);
        return $this->prepareArrayForJson($buildingsResponse->toArray());
    }

    // Mapear hotel a un edificio en Backnet
    public function mapBuildingsToBacknet(int $codeAgency, int|string $buildingCodeAgency, int $buildingCodeSidetours, string $systemHub, int $userId): bool
    {
        $query = DB::connection('odbc')->table(env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL'))
            ->select('edificio_nom as BUILDING_NAME')
            ->where('id_edificio', '=', $buildingCodeSidetours)
            ->limit(1)
            ->get();

        $agencyBuildingName = $query->isNotEmpty() ? $query[0]->BUILDING_NAME : '';
        $agencyBuildingName = htmlspecialchars($agencyBuildingName, ENT_QUOTES, 'UTF-8');

        //$timeStamp = date('Y-m-d H:i:s');
        $insert = DB::connection('odbc')->table(env('DB2_BUILDING_MAP_TABLE', 'SIDE_INT.MAP_HOTEL'))->insert([
            'TETTOO' => $codeAgency,
            'TEEDIG' => $buildingCodeAgency,
            'TEEDIS_BCK' => $buildingCodeSidetours,
            'NOMHOTT' => $agencyBuildingName,
            'TESISTEMA' => $systemHub,
            'ID_USUARIO' => $userId,
            'TIMESTAMP' => now()->toDateTimeString(),
        ]);
        return $insert;
    }
}

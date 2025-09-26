<?php

namespace App\Http\Controllers\buildings;

use App\Http\Controllers\Controller;
use App\Models\buildings\BuildingGroup;
use Illuminate\Http\Request;

class BuildingGroupController extends Controller
{
    protected $buildings;
    public function __construct(BuildingGroup $buildingGroup)
    {
        $this->buildings = $buildingGroup;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getBuildingsByOfficeAndNameFromDatastudio(?string $office = null, ?string $namebuilding = null)
    {
        $response =  $this->buildings->fetchBuildingsByOfficeAndNameFromDatastudio($office, $namebuilding);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificios para esta oficina.'], 404);
    }

    public function getBuildingsByOriginAndId(string $origin, int $idBuilding)
    {
        $response = $this->buildings->fetchBuildingByOriginAndId($origin, $idBuilding);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificios para este origen e id.'], 404);
    }

    public function getCodeBuildingOfAgency(string $origin, int $idBuilding, string $idAgency)
    {
        $response = $this->buildings->fetchCodeBuildingOfAgency($origin, $idBuilding,  $idAgency);

        if (!empty($response)) {
            return response()->json($response);
        }

        return response()->json(['message' => 'No se encontraron datos para esta combinación de edificio, origen y agencia.'], 404);
    }

    //-----------------------------------------------------------------------------------


    // not used
    // public function getBuildingsFromDatastudioByBuildingToGroupWithBuildings(string $office, string $nameBuilding)
    // {
    //     $buildings = new BuildingGroup();
    //     $response = $buildings->fetchDatastudioByBuildingToGroupWithBuildings($office, $nameBuilding);

    //     return response()->json($response);
    // }
    public function getBuildingsByOfficeFromDatastudio(string $office)
    {
        $response = $this->buildings->fetchBuildingsByOfficeFromDatastudio($office);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificios para esta oficina.'], 404);
    }
    //---------------------------------- INTEGRACIONES ----------------------------------

    public function getMappedBuildings(int $agencyCode, int|string|null $buildingCode = null, $systemHub = 'A')
    {
        $response = $this->buildings->fetchMapped($agencyCode, $buildingCode, $systemHub);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron edificios mapeados para los criterios especificados.'], 404);
    }

    public function getAgenciesWithMappedBuildings()
    {
        $response =  $this->buildings->fetchAgenciesWithMappedBuildings();

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron agencias con edificios mapeados.'], 404);
    }

    public function getUnmappedBuildings()
    {
        $response = $this->buildings->fetchUnmapped();

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron edificios no mapeados.'], 404);
    }
    //-----------------------------------------------------------------------------------
}

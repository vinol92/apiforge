<?php

namespace App\Http\Controllers\accommodations;

use App\Http\Controllers\Controller;
use App\Models\accommodations\AccommodationGroup;
use Illuminate\Http\Request;

class AccommodationGroupController extends Controller
{
    protected $accommodations;

    public function __construct(AccommodationGroup $accommodationGroup)
    {
        $this->accommodations = $accommodationGroup;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------
    // Obtener codigo de acomodacion nombrado por la agencia
    public function getCodeAcoOfBuilding(string $origin, int $idBuilding, string $idAgency, string $codeAco)
    {
        $response = $this->accommodations->fetchCodeAcoOfBuilding($origin, $idBuilding, $idAgency, $codeAco);

        if (!empty($response)) {
            return response()->json($response);
        }

        return response()->json([
            'message' => 'No se encontraron datos para esta combinación de edificio, origen, agencia y ACO.'
        ], 404);
    }

    public function getAccoByBuildingFromDatastudio(string $hotelName, int $limit = null)
    {
        $response = $this->accommodations->fetchAccoByBuildingFromDatastudio($hotelName, $limit);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones para este edificio.'], 404);
    }

    public function getAccoByOriginAndBuildingIdFromDatastudio(string $origin, string $idBuilding, int $limit = null)
    {
        $response = $this->accommodations->fetchAccoByOriginAndBuildingIdFromDatastudio($origin, $idBuilding, $limit);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones para este origen o id edificio.'], 404);
    }

    public function getMappedAccoByOriginAndBuildingIdFromDatastudio(string $origin, string $idBuilding, int $limit = null)
    {
        $response = $this->accommodations->fetchMappedAccoByOriginAndBuildingIdFromDatastudio($origin, $idBuilding, $limit);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones mapeadas para este origen o id edificio.'], 404);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    public function getMappedAccoByAgencyAndBuilding(int $agencyCode, int $buildingCode = 0, string $systemHub)
    {
        $response = $this->accommodations->fetchMappedAccoByAgencyAndBuilding($agencyCode, $buildingCode, $systemHub);
        $status = 200;
        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones mapeadas por estos parámetros.'], 404);
    }

    public function getAgenciesWithMappedAcco()
    {
        $response = $this->accommodations->fetchAgenciesWithMappedAcco();

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron agencias con acomodaciones mapeadas.'], 404);
    }

    public function getUnmappedAcco(int $office = -1, int $agencyCode = 0, int $sidetoursBuildingCode = 0)
    {
        $response = $this->accommodations->fetchUnmappedAcco($office, $agencyCode, $sidetoursBuildingCode);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones no mapeadas.'], 404);
    }
    //------------------------------------------------------------------------------------
}

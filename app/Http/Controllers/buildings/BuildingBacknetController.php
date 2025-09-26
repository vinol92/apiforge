<?php

namespace App\Http\Controllers\buildings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\buildings\BuildingBacknet;

class BuildingBacknetController extends Controller
{
    protected $buildings;
    public function __construct(BuildingBacknet $buildingBacknet)
    {
        $this->buildings = $buildingBacknet;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------
    public function getBuildingsByOfficeFromBacknet(string $office)
    {
        $response = $this->buildings->fetchBuildingsByOfficeFromBacknet($office);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificos para estas oficinas.'], 404);
    }

    public function getBuildingByIdFromBacknet(int $idBuilding)
    {
        $response = $this->buildings->fetchBuildingByIdFromBacknet($idBuilding);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificos para este id.'], 404);
    }
    //-----------------------------------------------------------------------------------
    public function getBuildingsByCityFromBacknet(string|null $city = null)
    {
        $response = $this->buildings->fetchBuildingsByCityFromBacknet($city);
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificos en esta ciudad.'], 404);
    }

    public function getBuildingsByNameAndOfficeFromBacknet(?string $hotelname = null, ?string $office = null, int $limit = 5)
    {
        $response = $this->buildings->fetchBuildingsByNameAndOfficeFromBacknet($hotelname, $office, $limit);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificos para este nombre y oficiona.'], 404);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    public function getSidetoursBuildingsBacknet(int|null $buildingCode = null)
    {
        $response = $this->buildings->fetchSidetousBuildingsBacknet($buildingCode);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron edificios de Sidetours Backnet por ID de edificio.'], 404);
    }

    public function setMappedBuildingsToBacknet(Request $request)
    {
        $request->merge([
            'isBacknet' => $request->input('isBacknet', false)
        ]);

        $validations = [
            'agency' => 'required|int',
            'buildingCodeAgency' => 'required|string',
            'buildingCodeSidetours' => 'required|int',
            'isBacknet' => 'boolean',
            'userId' => 'required|int'
        ];
        $request->validate($validations);  //Helper validate de Laravel

        // Obtener los datos del request
        $codeTO = $request->agency;
        $buildingCodeTO = $request->buildingCodeAgency;
        $buildingCodeSidetours = $request->buildingCodeSidetours;
        $systemHub = 'B';
        $userId = $request->userId;

        // Llamar al método en el modelo
        $mapped = $this->buildings->mapBuildingsToBacknet($codeTO, $buildingCodeTO, $buildingCodeSidetours, $systemHub, $userId);

        // Retornar la respuesta en formato JSON
        if ($mapped) {
            return response()->json([
                'success' => true,
                'message' => 'Edificio mapeado correctamente.',
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'No se pudo mapear el edificio.',
        ], 400);
    }

    //-----------------------------------------------------------------------------------

}

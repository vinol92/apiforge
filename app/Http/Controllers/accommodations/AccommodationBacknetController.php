<?php

namespace App\Http\Controllers\accommodations;

use App\Http\Controllers\Controller;
use App\Models\accommodations\AccommodationBacknet;
use Illuminate\Http\Request;

class AccommodationBacknetController extends Controller
{
    protected $accommodations;

    public function __construct(AccommodationBacknet $accommodationBacknet)
    {
        $this->accommodations = $accommodationBacknet;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getAccoByBuildingFromBacknet(string|null $nameBuilding = null)
    {
        $response = $this->accommodations->fetchAccoByBuildingFromBacknet($nameBuilding);
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones para este edificio.'], 404);
    }

    // public function getAccoByBuildingIdFromBacknet($idBuilding)
    // {
    //     $response = $this->accommodations->fetchAccoByBuildingIdFromBacknet($idBuilding);

    //     if (!empty($response)) {
    //         return response()->json($response);
    //     }
    //     return response()->json(['message' => 'No se encontraron acomodaciones para este id de edificio.'], 404);
    // }
    public function getAccoByBuildingIdFromBacknet($idBuilding, $dateIn, $dateOut)
    {
        $response = $this->accommodations->fetchAccoByBuildingIdFromBacknet($idBuilding, $dateIn,  $dateOut);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones para este id de edificio.'], 404);
    }
    //---------------------------------- INTEGRACIONES ----------------------------------

    public function setMappedAccoToBacknet(Request $request)
    {
        // Agregar valores por defecto si no se envían en la solicitud
        $request->merge([
            'systemHub' => $request->input('systemHub', 'B'),
            'accommodationCodeName' => $request->input('accommodationCodeName', ''),
            'startDate' => $request->input('startDate', ''),
            'endDate' => $request->input('endDate', ''),
        ]);

        // Validaciones
        $validations = [
            'agency' => 'required|int',
            'accommodationCodeAgency' => 'required|string',
            'accommodationCodeSidetours' => 'required|string',
            'buildingCodeSidetours' => 'required|int',
            'systemHub' => 'string',
            'accommodationCodeName' => 'string',
            'userId' => 'required|int',
            'startDate' => 'nullable|date',
            'endDate' => 'nullable|date',
        ];
        $request->validate($validations);

        // Recuperar parámetros del request
        $codeAgency = $request->agency;
        $accommodationCodeAgency = $request->accommodationCodeAgency;
        $accommodationCodeSidetours = $request->accommodationCodeSidetours;
        $accommodationCodeName = $request->input('accommodationCodeName', '');
        $buildingCodeSidetours = $request->buildingCodeSidetours;
        $systemHub = $request->systemHub;
        $userId = $request->userId;
        $startDate = $request->startDate;
        $endDate = $request->endDate;

        // Instancia del modelo y llamada al método
        $mapped = $this->accommodations->mapAccoToBacknet($codeAgency, $accommodationCodeAgency, $accommodationCodeSidetours, $buildingCodeSidetours, $accommodationCodeName, $systemHub, $userId, $startDate, $endDate);

        // Respuesta del controlador
        if ($mapped) {
            return response()->json([
                'success' => true,
                'message' => 'Acomodación mapeada correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No se pudo mapear la acomodación.',
        ], 400);
    }

    public function getAccoByBuildingidAgencyid(int $buildingCode = 0, int $agencyCode = 0)
    {
        $response = $this->accommodations->fetchAccoByBuildingidAgencyid($buildingCode, $agencyCode);
        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones de Sidetours Backnet por ID de edificio y agencia.'], 404);
    }
    //-----------------------------------------------------------------------------------

}

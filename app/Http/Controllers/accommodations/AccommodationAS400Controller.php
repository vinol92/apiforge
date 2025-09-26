<?php

namespace App\Http\Controllers\accommodations;

use App\Http\Controllers\Controller;
use App\Models\accommodations\AccommodationAS400;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Request;

class AccommodationAS400Controller extends Controller
{
    protected $accommodations;

    // Inyectamos la dependencia en el constructor
    public function __construct(AccommodationAS400 $accommodationAS400)
    {
        $this->accommodations = $accommodationAS400;
    }

    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getAccoByBuildingFromAS400(?string $nameBuilding = null)
    {

        $response = $this->accommodations->fetchAccoByBuildingFromAS400($nameBuilding);
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones para este edificio']);
    }

    public function getAccoByBuildingIdFromAS400($idBuilding, $dateIn, $dateOut)
    {
        $response = $this->accommodations->fetchAccoByBuildingIdFromAS400($idBuilding, $dateIn, $dateOut);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones para este edificio']);
    }

    //-----------------------------------------------------------------------------------

    public function getAccommodationsSidetours()
    {
        $response = $this->accommodations->fetchAccommodationsSidetours();

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones en sidetours']);
    }
    //---------------------------------- INTEGRACIONES ----------------------------------

    public function getDuplicateAccommods(
        int $codeAgency,
        int|string $accommodationCodeAgency,
        string $accommodationCodeSidetours,
        int $buildingCodeSidetours,
        string $systemHub = 'A',
        string $startDate,
        string $endDate
    ) {
        $response = $this->accommodations->fetchDuplicateAccommods($codeAgency, $accommodationCodeAgency, $accommodationCodeSidetours, $buildingCodeSidetours, $systemHub, $startDate, $endDate);

        if (empty($response)) {
            return response()->json([
                'success' => true,
                'message' => 'No hay acomodaciones que se solapen en el tiempo.'
            ]);
        }
        return response()->json([
            'success' => false,
            'message' => 'Existen acomodaciones que se solapan en el tiempo.',
            'data' => $response
        ]);
    }
    public function setMappedAccoToAS400(Request $request)
    {
        // Agregar valores por defecto si no se envían en la solicitud
        $request->merge([
            'systemHub' => $request->input('systemHub', 'A'),
            'accommodationCodeName' => $request->input('accommodationCodeName', ''),
            'startDate' => $request->input('startDate', ''),
            'endDate' => $request->input('endDate', ''),
        ]);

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

        $codeAgency = $request->agency;
        $accommodationCodeAgency = $request->accommodationCodeAgency;
        $accommodationCodeSidetours = $request->accommodationCodeSidetours;
        $accommodationCodeName = $request->input('accommodationCodeName', '');
        $buildingCodeSidetours = $request->buildingCodeSidetours;
        $systemHub = $request->systemHub;
        $userId = $request->userId;
        $startDate = $request->startDate;
        $endDate = $request->endDate;

        $mapped = $this->accommodations->mapAccoToAS400(
            $codeAgency,
            $accommodationCodeAgency,
            $accommodationCodeSidetours,
            $buildingCodeSidetours,
            $accommodationCodeName,
            $systemHub,
            $userId,
            $startDate,
            $endDate
        );

        return response()->json($mapped, $mapped['success'] ? 200 : 400, ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public function unmapAccommodationsOnReservations()
    {
        $response = $this->accommodations->unmapAccommodationsOnReservations();

        return response()->json([
            'success' => $response['success'],
            'data' => [
                'unmapped' => $response['unmappedAccommodations']
            ]
        ]);
    }

    public function updateReservationMapping()
    {
        $mapped = $this->accommodations->mapAccommodationsOnReservations();
        $unmapped = $this->accommodations->unmapAccommodationsOnReservations();

        // Verificar si ambos procesos fueron exitosos
        if (!$mapped['success'] || !$unmapped['success']) {
            throw new Exception("Ha ocurrido un error al intentar mapear las reservas");
        }

        return response()->json([
            'success' => true,
            'data' => [
                'message' => 'Se han actualizado ' . $mapped['mappedAccommodations'] . ' mapeos de acomodaciones y se han quitado ' . $unmapped['unmappedAccommodations'] . ' mapeos de acomodaciones.'
            ],
            'meta' => [
                'accommodationsMappingUpdated' => $mapped['mappedAccommodations'],
                'accommodationsMappingsRemoved' => $unmapped['unmappedAccommodations']
            ]
        ]);
    }

    public function getSidetoursAcco()
    {
        $this->accommodations->fetchSidetoursAcco();

        $response = $this->accommodations->getAccommodation();
        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron acomodaciones de Sidetours.'], 404);
    }

    public function unmapAccoFromAS400(Request $request)
    {
        try {
            // Validación de la solicitud
            $validatedData = $request->validate([
                'agencyCode' => 'required|integer',
                'agencyAccommodationCode' => 'required|string',
                'sidetoursAccommodationCode' => 'required|string',
                'sidetoursBuildingCode' => 'required|integer',
                'systemHub' => 'required|string',
            ]);

            // Extraer los datos validados
            $systemHub = $validatedData['systemHub'] ?? 'AS400';
            $agencyCode = $validatedData['agencyCode'];
            $agencyAccommodationCode = $validatedData['agencyAccommodationCode'];
            $sidetoursAccommodationCode = $validatedData['sidetoursAccommodationCode'];
            $sidetoursBuildingCode = $validatedData['sidetoursBuildingCode'];

            $deleted = $this->accommodations->unmapAccoFromAS400(
                $agencyCode,
                $agencyAccommodationCode,
                $sidetoursAccommodationCode,
                $sidetoursBuildingCode,
                $systemHub
            );

            // Verificar el resultado de la eliminación
            if ($deleted) {
                return response()->json([
                    'success' => true,
                    'message' => 'Acomodación desmapeada correctamente.',
                ], 200);
            }

            // Si no se encontró la acomodación para desmapear
            return response()->json([
                'success' => false,
                'message' => 'No se encontró la acomodación para desmapear.',
            ], 404);
        } catch (\Exception $e) {
            // Manejar cualquier excepción
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al desmapear la acomodación.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    //-----------------------------------------------------------------------------------

}

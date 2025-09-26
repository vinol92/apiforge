<?php

namespace App\Http\Controllers\buildings;

use App\Http\Controllers\Controller;
use App\Models\buildings\BuildingAS400;
use App\Traits\FormatTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BuildingAS400Controller extends Controller
{
    protected $buildings;
    public function __construct(BuildingAS400 $buildingAS400)
    {
        $this->buildings = $buildingAS400;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getBuildingsByOfficeFromAS400(string $office)
    {
        $response =  $this->buildings->fetchBuildingsByOfficeFromAS400($office);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraror edificios para estas oficinas'], 404);
    }

    public function getBuildingByIdFromAS400(int $idBuilding)
    {
        $response = $this->buildings->fetchBuildingByIdFromAS400($idBuilding);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraror edificios para este id'], 404);
    }
    public function getBuildingEmailByIdFromAS400(int $idBuilding)
    {
        $response = $this->buildings->fetchBuildingEmailByIdFromAS400($idBuilding);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontró email para este id de edificio'], 404);
    }


    //-----------------------------------------------------------------------------------

    public function getAgencyBuildings(int $agencyCode)
    {
        $response = $this->buildings->fetchAgencyBuildingsFromAS400($agencyCode);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraror edificios para estas agencias'], 404);
    }

    public function getAgencyBuildingByCode(int $agencyCode, int|string $buildingCode)
    {
        $response =  $this->buildings->fetchAgencyBuildingsFromAS400($agencyCode, $buildingCode);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraror edificios para estas agencias y por codigo edificio'], 404);
    }

    public function getMappedBuilding(int $agencyCode, int|string $buildingCode)
    {
        $response = $this->buildings->fetchMappedBuilding($agencyCode, $buildingCode);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron edificios mapeados para esta agencia y código de edificio'], 404);
    }

    public function getMappedAgencyBuilding(int $agencyCode, int|string $buildingCode)
    {
        $response = $this->buildings->fetchMappedAgencyBuilding($agencyCode, $buildingCode);

        if (!empty($response)) {
            return response()->json([
                'isMapped' => !empty($response),
                'mappedBuildings' => $response
            ]);
        }

        return response()->json(['message' => 'No se encontraron edificios para esta agencia y código de edificio'], 404);
    }

    public function updateReservationMapping()
    {
        $mapped = $this->buildings->mapBuildingsOnReservations();
        $unmapped = $this->buildings->unmapBuildingsOnReservations();

        // Verificar si las operaciones fueron exitosas
        if (!$mapped['success'] || !$unmapped['success']) {
            throw new Exception("Ha ocurrido un error al intentar mapear las reservas");
        }
        $response = [
            'success' => true,
            'data' => [
                'message' => 'Se han actualizado ' . $mapped['mappedBuildings'] . ' mapeos de edificios y se han quitado ' . $unmapped['unmappedBuildings'] . ' mapeos de edificios.',
            ],
            'meta' => [
                'buildingMappingsUpdated' => $mapped['mappedBuildings'],
                'buildingMappingsRemoved' => $unmapped['unmappedBuildings'],
            ]
        ];
        return response()->json($response);
    }

    public function getBuildingsByNameAndOfficeFromAS400(?string $hotelname = null, string $office, int $limit = 5)
    {
        $response = $this->buildings->fetchBuildingsByNameAndOfficeFromAS400($hotelname, $office, $limit);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron edificios por este nombre y oficina'], 404);
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    public function getSidetoursBuildingFromAS400(?int $buildingCode = null)
    {
        $response =  $this->buildings->fetchSidetoursBuildingsFromAS400($buildingCode);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron edificios de Sidetours por ID de edificio'], 404);
    }

    public function getUnamappedAgencyBuildings(int $agency, int|string|null $buildingCode = null, bool $unmapped = false)
    {
        $response = $this->buildings->fetchUnamappedAgencyBuildings($agency, $buildingCode, $unmapped);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }

        return response()->json(['message' => 'No se encontraron edificios no mapeados por código de agencia'], 404);
    }

    public function setMappedBuildingsToAS400(Request $request)
    {
        // Agregar por defecto el valor de 'isBacknet' si no se envía
        $request->merge([
            'isBacknet' => $request->input('isBacknet', false),
        ]);

        // Validaciones
        $validations = [
            'agency' => 'required|int',
            'buildingCodeAgency' => 'required|string',
            'buildingCodeSidetours' => 'required|int',
            'isBacknet' => 'boolean',
            'userId' => 'required|int',
            'extras' => 'array'
        ];
        $request->validate($validations);

        // Recuperar parámetros del request
        $codeTO = $request->input('agency');
        $buildingCodeTO = $request->input('buildingCodeAgency');
        $buildingCodeSidetours = $request->input('buildingCodeSidetours');
        $systemHub = 'A';
        $userId = $request->input('userId');
        $extras = $request->extras ?? [];
        // Instancia del modelo y llamada al método
        $mapped = $this->buildings->mapBuildingsToAS400($codeTO, $buildingCodeTO, $buildingCodeSidetours, $systemHub, $userId, $extras);

        if ($mapped['status'] === 'success') {
            return response()->json([
                'success' => true,
                'message' => 'Edificio mapeado correctamente.',
                'data' => $mapped,
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => $mapped['message'] ?? 'No se pudo mapear el edificio.',
            'data' => $mapped,
        ], 400);
    }

    public function unmapBuildingsFromAS400(Request $request)
    {
        try {
            // Validar la solicitud
            $validatedData = $request->validate([
                'data.systemHub' => 'nullable|string',
                'data.agencyCode' => 'required|integer',
                'data.agencyBuildingCode' => 'required|string',
                'data.sidetoursBuildingCode' => 'required|integer',
            ]);

            // Extraer los datos validados
            $systemHub = $validatedData['data']['systemHub'] ?? 'AS400';
            $agencyCode = $validatedData['data']['agencyCode'];
            $agencyBuildingCode = $validatedData['data']['agencyBuildingCode'];
            $sidetoursBuildingCode = $validatedData['data']['sidetoursBuildingCode'];

            $operationSuccess = $this->buildings->unmapBuildingsFromAS400($agencyCode, $agencyBuildingCode, $sidetoursBuildingCode, $systemHub);

            // Respuesta según el resultado de la operación
            if ($operationSuccess) {
                return response()->json([
                    'success' => true,
                    'message' => 'Mapeo borrado correctamente.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'No se encontró ningún mapeo para borrar.',
            ], 404);
        } catch (ValidationException $e) {
            // Manejo de errores de validación
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            // Manejo de errores generales
            return response()->json([
                'success' => false,
                'message' => 'Error al borrar el mapeo: ' . $e->getMessage(),
            ], 500);
        }
    }

    //-------------------------------------------------------------------------------------

}

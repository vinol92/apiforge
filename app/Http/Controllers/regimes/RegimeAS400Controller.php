<?php

namespace App\Http\Controllers\regimes;

use App\Http\Controllers\Controller;
use App\Models\regimes\RegimeAS400;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegimeAS400Controller extends Controller
{
    protected $regimes;
    public function __construct(RegimeAS400 $regimesAS400)
    {
        $this->regimes = $regimesAS400;
    }

    //-----------------------------------------------------------------------------------

    public function updateReservationMapping()
    {
        // Ejecutar el mapeo de reservas
        $mapped = $this->regimes->mapOnReservations();

        // Ejecutar el desmapeo de reservas
        $unmapped = $this->regimes->unmapOnReservations();

        // Validar el éxito de las operaciones
        if (!$mapped['success'] || !$unmapped['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Ha ocurrido un error al intentar mapear las reservas.',
            ], 500);
        }

        // Construir la respuesta en caso de éxito
        return response()->json([
            'success' => true,
            'message' => 'Se han actualizado ' . $mapped['mapped'] . ' mapeos de acomodaciones y se han quitado ' . $unmapped['unmapped'] . ' mapeos de regímenes.',
            'data' => [
                'mappingUpdated' => $mapped['mapped'],
                'mappingsRemove' => $unmapped['unmapped'],
            ],
        ]);
    }
    //---------------------------------- INTEGRACIONES ----------------------------------

    public function setMappedRegimesToAS400(Request $request)
    {
        try {
            // Validación de la solicitud
            $validatedData = $request->validate([
                'agency' => 'required|string',
                'agencyRegimeCode' => 'required|string',
                'sidetoursRegimeCode' => 'required|string',
                'systemHub' => 'nullable|string',
                'sidetoursBuildingCode' => 'nullable|integer',
                'userId' => 'required|integer',
            ]);

            // Extraer datos validados
            $agencyCode = $validatedData['agency'];
            $agencyRegimeCode = $validatedData['agencyRegimeCode'];
            $sidetoursRegimeCode = $validatedData['sidetoursRegimeCode'];
            $sidetoursBuildingCode = $validatedData['sidetoursBuildingCode'] ?? 0;
            $systemHub = $validatedData['systemHub'] ?? 'A';
            $userId = $validatedData['userId'];

            $operationSuccess = $this->regimes->mapRegimesToAS400($agencyCode, $agencyRegimeCode, $sidetoursRegimeCode, $sidetoursBuildingCode, $systemHub, $userId);

            // Manejo de la respuesta
            if ($operationSuccess) {
                return response()->json([
                    'success' => true,
                    'message' => 'Régimen mapeado correctamente.',
                ]);
            }
            return response()->json([
                'success' => false,
                'message' => 'No se pudo mapear el régimen.',
            ], 500);
        } catch (ValidationException $e) {
            // Manejo de errores de validación
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al mapear el régimen.',
                'error' => mb_convert_encoding($e->getMessage(), 'UTF-8', 'auto'), // <---- cambio clave
            ], 500);
        }
    }

    public function unmapRegimesFromAS400(Request $request)
    {
        try {
            // Validación de la solicitud
            $validatedData = $request->validate([
                'agencyCode' => 'required|integer',
                'agencyRegimeCode' => 'required|string',
                'sidetoursRegimeCode' => 'required|string',
                'sidetoursBuildingCode' => 'required|integer',
                'systemHub' => 'required|string',
            ]);

            // Extraer los datos validados
            $systemHub = $validatedData['systemHub'] ?? 'AS400';
            $agencyCode = $validatedData['agencyCode'];
            $agencyRegimeCode = $validatedData['agencyRegimeCode'];
            $sidetoursRegimeCode = $validatedData['sidetoursRegimeCode'];
            $sidetoursBuildingCode = $validatedData['sidetoursBuildingCode'];

            $deleted = $this->regimes->unmapRegimesFromAS400(
                $agencyCode,
                $agencyRegimeCode,
                $sidetoursRegimeCode,
                $sidetoursBuildingCode,
                $systemHub
            );

            // Verificar el resultado de la eliminación
            if ($deleted) {
                return response()->json([
                    'success' => true,
                    'message' => 'Régimen desmapeado correctamente.',
                ], 200);
            }

            // Si no se encontró el régimen para desmapear
            return response()->json([
                'success' => false,
                'message' => 'No se encontró el régimen para desmapear.',
            ], 404);
        } catch (\Exception $e) {
            // Manejar cualquier excepción
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al desmapear el régimen.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

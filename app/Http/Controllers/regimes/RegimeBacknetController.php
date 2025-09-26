<?php

namespace App\Http\Controllers\regimes;

use App\Http\Controllers\Controller;
use App\Models\regimes\RegimeBacknet;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RegimeBacknetController extends Controller
{
    protected $regimes;
    public function __construct(RegimeBacknet $regimesBacknet)
    {
        $this->regimes = $regimesBacknet;
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    public function setMappedRegimesToBacknet(Request $request)
    {
        try {
            // Validación de la solicitud
            $validatedData = $request->validate([
                'agency' => 'required|integer',
                'agencyRegimeCode' => 'required|string',
                'sidetoursRegimeCode' => 'required|string',
                'systemHub' => 'nullable|string',
                'sidetoursBuildingCode' => 'nullable|integer',
                'userId' => 'required|integer',
            ]);

            // Extraer los datos validados
            $agencyCode = $validatedData['agency'];
            $agencyRegimeCode = $validatedData['agencyRegimeCode'];
            $sidetoursRegimeCode = $validatedData['sidetoursRegimeCode'];
            $sidetoursBuildingCode = $validatedData['sidetoursBuildingCode'] ?? 0;
            $systemHub = $validatedData['systemHub'] ?? 'B';
            $userId = $validatedData['userId'];

            $operationSuccess = $this->regimes->mapRegimesToBacknet($agencyCode, $agencyRegimeCode, $sidetoursRegimeCode, $sidetoursBuildingCode, $systemHub, $userId);

            // Manejo de la respuesta en función del resultado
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
            // Manejo de errores generales
            return response()->json([
                'success' => false,
                'message' => 'Error al mapear el régimen: ' . $e->getMessage(),
            ], 500);
        }
    }
    //-----------------------------------------------------------------------------------
}

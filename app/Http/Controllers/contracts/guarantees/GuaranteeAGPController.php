<?php

namespace App\Http\Controllers\contracts\guarantees;

use App\Http\Controllers\Controller;
use App\Models\contracts\guarantees\GuaranteeAGP;
use Illuminate\Http\Request;

class GuaranteeAGPController extends Controller
{
    public function getGuaranteesByOriginAndBuildingId(string $origin, int|string $idBuilding)
    {
        $response = GuaranteeAGP::fetchGuaranteesByOriginAndBuildingId($origin, $idBuilding);

        if (!empty($response)) {
            return response()->json([
                'hay_garantias' => true,
                'datos' => $response
            ]);
        }

        return response()->json([
            'hay_garantias' => false,
            'message' => 'No se encontraron garantías para ese edificio y origen.'
        ], 404);
    }
}

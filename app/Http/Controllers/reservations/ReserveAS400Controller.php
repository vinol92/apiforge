<?php

namespace App\Http\Controllers\reservations;

use App\Http\Controllers\Controller;
use App\Models\reservations\ReserveAS400;
use Illuminate\Http\Request;

class ReserveAS400Controller extends Controller
{
    protected $reserve;
    public function __construct(ReserveAS400 $reserveAS400)
    {
        $this->reserve = $reserveAS400;
    }
    //---------------------------------- INTEGRACIONES ----------------------------------

    public function editExternalBuilding(Request $request)
    {
        $agencyCode = $request->input('agencyCode');
        $reservationReference = $request->input('reservationReference');
        $systemHub = $request->input('systemHub');
        $externalBuildingCode = $request->input('externalBuildingCode');
        $newId = $request->input('newId');

        // Llamamos al método del modelo para actualizar
        $updated = $this->reserve->updateExternalBuilding(
            $agencyCode,
            $reservationReference,
            $systemHub,
            $externalBuildingCode,
            $newId
        );

        // Generar la respuesta directamente en el controlador
        if ($updated) {
            return response()->json([
                'success' => true,
                'message' => 'Cambio realizado correctamente',
            ], 200);
        }
        return response()->json([
            'success' => false,
            'message' => 'No se pudo realizar el cambio',
        ], 400);
    }

    //-----------------------------------------------------------------------------------

}

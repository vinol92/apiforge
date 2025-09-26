<?php

namespace App\Http\Controllers\fees;

use App\Http\Controllers\Controller;
use App\Models\fees\FeeBacknet;
use Illuminate\Http\Request;

class FeeBacknetController extends Controller
{
    protected $fees;
    public function __construct(FeeBacknet $FeeBacknet)
    {
        $this->fees = $FeeBacknet;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getFeesByBuildingAndAccAndDatesFromBacknet($idBuilding, $idAcco, $dateIn, $dateOut, $idContracts = null)
    {
        $response = $this->fees->fetchFeesByBuildingAndAccAndDatesFromBacknet($idBuilding, $idAcco, $dateIn, $dateOut, $idContracts);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron tarifas para este edificio, acomodación o fecha.'], 404);
    }
    //-----------------------------------------------------------------------------------

    public function getFeesByContractIdFromBacknet(int $contractId)
    {
        $response = $this->fees->fetchFeesByContractIdFromBacknet($contractId);
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron tarifas para este contrato.'], 404);
    }
}

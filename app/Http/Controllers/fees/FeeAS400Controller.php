<?php

namespace App\Http\Controllers\fees;

use App\Http\Controllers\Controller;
use App\Models\fees\FeeAS400;
use Illuminate\Http\Request;

class FeeAS400Controller extends Controller
{
    protected $fees;
    public function __construct(FeeAS400 $feesAS400)
    {
        $this->fees = $feesAS400;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getFeesByBuildingAndAccAndDatesFromAS400($idBuilding, $idAcco, $dateIn, $dateOut, $officeCode)
    {
        $response = $this->fees->fetchFeesByBuildingAndAccAndDatesFromAS400($idBuilding, $idAcco, $dateIn, $dateOut, $officeCode);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron tarifas para este id edificio, acomodacion o fecha.'], 404);
    }
    //-----------------------------------------------------------------------------------

}

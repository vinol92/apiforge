<?php

namespace App\Http\Controllers\periods;

use App\Http\Controllers\Controller;
use App\Models\periods\PeriodBacknet;
use Illuminate\Http\Request;

class PeriodBacknetController extends Controller
{
    protected $periods;
    public function __construct(PeriodBacknet $periodsBacknet)
    {
        $this->periods = $periodsBacknet;
    }
    public function getPeriodsbyContractNameFromBacknet(string|null $contractName = null)
    {
        $response = $this->periods->fetchPeriodsbyContractNameFromBacknet($contractName);
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron periodos con el nombre de este contrato.'], 404);
    }

    public function getPeriodsByContractIdFromBacknet(int $contractId)
    {
        $response = $this->periods->fetchPeriodsByContractIdFromBacknet($contractId);
        if (!empty($response)) {
            return response()->json($response);
        }

        return response()->json(['message' => 'No se encontraron períodos con el id de este contrato.'], 404);
    }


    //---------------------------------- STOPSALES 2.0 ----------------------------------


    //-----------------------------------------------------------------------------------
}

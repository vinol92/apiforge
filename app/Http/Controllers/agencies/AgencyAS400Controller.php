<?php

namespace App\Http\Controllers\agencies;

use App\Http\Controllers\Controller;
use App\Models\agencies\AgencyAS400;
use Illuminate\Http\Request;

class AgencyAS400Controller extends Controller
{
    protected $agencies;
    public function __construct(AgencyAS400 $agencyAS400)
    {
        $this->agencies = $agencyAS400;
    }
    //----------------------------------------------------------------------

    public function getAgenciesById(?int $code = null)
    {
        $response =  $this->agencies->fetchAgenciesById($code);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron agencias por el código proporcionado'], 404);
    }

    //----------------------------------------------------------------------

}

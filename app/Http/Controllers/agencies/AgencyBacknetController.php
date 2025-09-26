<?php

namespace App\Http\Controllers\agencies;

use App\Http\Controllers\Controller;
use App\Models\agencies\AgencyBacknet;
use Illuminate\Http\Request;

class AgencyBacknetController extends Controller
{
    protected $agencies;
    public function __construct(AgencyBacknet $agencyAS400)
    {
        $this->agencies = $agencyAS400;
    }
    //----------------------------------------------------------------------

    public function getAllAgencies()
    {
        $response = $this->agencies->fetchAllAgencies();
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron agencias.'], 404);
    }

    //----------------------------------------------------------------------

}

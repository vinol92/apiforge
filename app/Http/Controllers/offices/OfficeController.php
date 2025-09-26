<?php

namespace App\Http\Controllers\offices;

use App\Http\Controllers\Controller;
use App\Models\offices\Office;
use Illuminate\Http\Request;

class OfficeController extends Controller
{
    protected $offices;
    public function __construct(Office $office)
    {
        $this->offices = $office;
    }
    public function getAllOfficesFromBacknet()
    {
        $response = $this->offices->fetchAllOfficesFromBacknet();
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron oficinas.'], 404);
    }

    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getAllOfficesFromAndromeda()
    {
        $response = $this->offices->fetchAllOfficesFromAndromeda();
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron oficinas.'], 404);
    }
    //-----------------------------------------------------------------------------------
}

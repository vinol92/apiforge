<?php

namespace App\Http\Controllers\contracts;

use App\Http\Controllers\Controller;
use App\Models\contracts\ContractsAS400;
use Illuminate\Http\Request;

class ContractsAS400Controller extends Controller
{
    protected $contracts;
    public function __construct(ContractsAS400 $contractsAS400)
    {
        $this->contracts = $contractsAS400;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getContractsByBuildingFromAS400($idsBuildings)
    {
        // Verificar si se proporcionaron IDs de edificios
        $idsBuildings = $idsBuildings ? explode(',', $idsBuildings) : [];
        $response = $this->contracts->fetchContractsByBuildingFromAS400($idsBuildings);
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron contratos para este id edificio.'], 404);
    }

    public function getContractsByBuildingAndAccoAndDatesFromAS400($idBuilding, $idAcco, $dateIn, $dateOut)
    {
        $response = $this->contracts->fetchContractsByBuildingAndAccoAndDatesFromAS400($idBuilding, $idAcco, $dateIn, $dateOut);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron contratos para este edificio, acomodacion o fecha.'], 404);
    }

    public function getContractsByBuildingAccoDatesAndRegimenFromAS400($idBuilding, $idAcco, $dateIn, $dateOut, $regCodes)
    {
        $response = $this->contracts->fetchContractsByBuildingAccoDatesAndRegimen(
            $idBuilding,
            $idAcco,        // string o array, ya está soportado
            $dateIn,
            $dateOut,
            $regCodes
        );

        if (!empty($response)) {
            return response()->json($response);
        }

        return response()->json([
            'message' => 'No se encontraron contratos para este edificio, acomodación, fechas o regímenes.'
        ], 404);
    }

    //-----------------------------------------------------------------------------------
}

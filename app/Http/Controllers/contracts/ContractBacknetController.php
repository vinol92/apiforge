<?php

namespace App\Http\Controllers\contracts;

use App\Http\Controllers\Controller;
use App\Models\contracts\ContractBacknet;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class ContractBacknetController extends Controller
{
    protected $contracts;
    public function __construct(ContractBacknet $contractsBacknet)
    {
        $this->contracts = $contractsBacknet;
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getContractByIdFromBacknet(int $idContract)
    {
        $response = $this->contracts->fetchContractByIdFromBacknet($idContract);
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron contratos para este id edificio.'], 404);
    }

    public function getContractsByBuildingAndAccoAndDatesFromBacknet($idBuilding, $idAcco, $dateIn, $dateOut)
    {
        $response = $this->contracts->fetchContractsByBuildingAndAccoAndDatesFromBacknet($idBuilding, $idAcco, $dateIn, $dateOut);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron contratos para este edificio, acomodacion o fecha.'], 404);
    }

    public function getContractsByBuildingAccoDatesAndRegimen($idBuilding, $idAcco, $dateIn, $dateOut, $regCode)
    {
        $response = $this->contracts->fetchContractsByBuildingAccoDatesAndRegimen(
            $idBuilding,
            $idAcco,
            $dateIn,
            $dateOut,
            $regCode
        );

        if (!empty($response)) {
            return response()->json($response);
        }

        return response()->json(['message' => 'No se encontraron contratos para los parametros proporcionados.'], 404);
    }


    //-----------------------------------------------------------------------------------


    public function getContractsByBuildingFromBacknet($idsBuildings = null)
    {
        if ($idsBuildings !== null) {
            // Convertir la cadena de IDs en un array
            $idsBuildings = explode(',', $idsBuildings); // Cambia el separador según la URL
        } else {
            // Si no se proporcionaron IDs, asignar un array vacío
            $idsBuildings = [];
        }
        $response = $this->contracts->fetchContractsByBuildingFromBacknet($idsBuildings);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron contratos para este id de edificio.'], 404);
    }
    public function getOffContractsByBuildingFromBacknet(string $idEdificio)
    {
        $response = $this->contracts->fetchOffContractsByBuildingFromBacknet($idEdificio);

        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron contratos no activos para este id de edificio.'], 404);
    }
}

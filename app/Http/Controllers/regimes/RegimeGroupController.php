<?php

namespace App\Http\Controllers\regimes;

use App\Http\Controllers\Controller;
use App\Models\regimes\RegimeGroup;
use Illuminate\Http\Request;

class RegimeGroupController extends Controller
{
    protected $regimes;
    public function __construct(RegimeGroup $regimesGroup)
    {
        $this->regimes = $regimesGroup;
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    public function getMappedRegimes(int $agencyId, string $systemHub = 'A', int $buildingId = null,)
    {
        $response = $this->regimes->fetchMappedRegimes($agencyId, $buildingId, $systemHub);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontro regímen mapeado por agencia y edificio']);
    }

    public function getAgenciesWithMappedRegimes()
    {
        $response = $this->regimes->fetchAgenciesWithMappedRegimes();

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontro agencias con regímenes mapeados.']);
    }

    public function getSidetoursRegimes()
    {
        $response = $this->regimes->fetchSidetoursRegimes();
        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontro regímenes de Sidetours.']);
    }
    public function getUnmappedRegimes(int $office = -1, int $agencyId = 0, int $buildingId = 0)
    {
        $response = $this->regimes->fetchUnmappedRegimes($office, $agencyId, $buildingId);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontro regímenes no mapeados por oficina, agencia y edificio.']);
    }

    //-----------------------------------------------------------------------------------
}

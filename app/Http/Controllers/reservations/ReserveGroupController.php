<?php

namespace App\Http\Controllers\reservations;

use App\Http\Controllers\Controller;
use App\Models\reservations\ReserveGroup;
use Illuminate\Http\Request;


class ReserveGroupController extends Controller
{
    protected $reserve;
    public function __construct(ReserveGroup $reserveGroup)
    {
        $this->reserve = $reserveGroup;
    }

    //---------------------------------- INTEGRACIONES ----------------------------------

    public function getReservationsByAgencyAndProcessDate(int $agencyCode, string $dateFrom, string $dateTo, int $office)
    {
        $response = $this->reserve->fetchReservationsByAgencyAndProcessDate($agencyCode, $dateFrom, $dateTo, $office);

        // Verifica si la respuesta tiene datos
        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }

        // Respuesta cuando no hay datos
        return response()->json([
            'message' => 'No se encontraron reservas para los parámetros especificados.',
            'agencyCode' => $agencyCode,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'office' => $office,
        ], 404);
    }

    public function getReservationsByReference(string $externalReference)
    {
        $response = $this->reserve->fetchReservationsByReference($externalReference);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron reservas externas.'], 404);
    }

    public function getReservationsByProcessDate(string $dateFrom, string $dateTo)
    {
        $response = $this->reserve->fetchReservationsByProcessDate($dateFrom, $dateTo);

        if (!empty($response)) {
            return response()->json([
                'success' => true,
                'data' => $response
            ]);
        }
        return response()->json(['message' => 'No se encontraron reservas para estas fechas.'], 404);
    }

    //-----------------------------------------------------------------------------------
}

<?php

namespace App\Http\Controllers\reservations;

use App\Http\Controllers\Controller;
use App\Models\accommodations\AccommodationBacknet;
use App\Models\reservations\ReserveBacknet;
use Illuminate\Http\Request;

class ReserveBacknetController extends Controller
{
    protected $reserve;
    public function __construct(ReserveBacknet $reserveBacknet)
    {
        $this->reserve = $reserveBacknet;
    }
    //Combina la informacion de reserve y de accommodation desde la base de datos de backnet 
    public function getReservationsByBuildingFromBacknet(string|null $nameBuilding = null)
    {
        $response = $this->reserve->fetchReservationsByBuildingFromBacknet($nameBuilding);

        // Obtener los accommodation
        $accommodation = new AccommodationBacknet();
        $accommodations = $accommodation->fetchAccommodationsByBuilding($nameBuilding);

        // Combinamos las reservas con sus accommodation
        foreach ($response as &$reservation) {
            // Encuentra los accommodation que coinciden con el id_edificio de la reserva
            $matchingAccommodation = collect($accommodations)->firstWhere('id_edificio', $reservation['id_edificio']);

            // Si encontra una accommodation, asignamos los campos
            if ($matchingAccommodation) {
                $reservation['acomod_cod'] = $matchingAccommodation['acomod_cod'];
                $reservation['acomod_des'] = $matchingAccommodation['acomod_des'];
                $reservation['tipoacomodacion_nombre'] = $matchingAccommodation['tipoacomodacion_nombre'];
            } else {
                $reservation['acomod_cod'] = null;
                $reservation['acomod_des'] = null;
                $reservation['tipoacomodacion_nombre'] = null;
            }
        }
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron reservas para este edificio.'], 404);
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------



    //-----------------------------------------------------------------------------------

}

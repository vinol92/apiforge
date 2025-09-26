<?php

namespace App\Models\reservations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReserveBacknet extends Model
{
    protected $connection = 'backnet';
    protected $table = '197_reservas';

    // Obtener reservas por nombre de edificio desde la base de datos backnet
    public function fetchReservationsByBuildingFromBacknet(string|null $nameBuilding): array
    {
        $query = $this->from('197_reservas as r')
            ->join('197_edificios as e', 'r.id_edificio', '=', 'e.id_edificio')
            ->join('197_agencies as a', 'r.id_agencia', '=', 'a.id_agencia')
            ->join('197_regimenes as rg', 'r.reserva_regimen', '=', 'rg.id');

        // Filtrar por nombre de edificio
        if (!empty($nameBuilding)) {
            $query->whereRaw('LOWER(e.edificio_nom) LIKE ?', ['%' . strtolower($nameBuilding) . '%']);
        }

        $reservesResponse = $query->select([
            'r.id_reserva',
            'r.reserva_estado',
            'r.reserva_localizador',
            'r.reserva_localizador_side',
            'r.reserva_data',
            'r.reserva_datai',
            'r.reserva_dataf',
            'r.reserva_numhabitaciones',
            'r.reserva_defadultos',
            'r.reserva_defninsa',
            'r.reserva_defninsb',
            'r.reserva_defbebes',
            'r.reserva_precioventa',
            'r.reserva_precioventatraslado',
            'r.reserva_precioventaextras',
            'r.reserva_preciocoste',
            'r.reserva_preciocostetraslado',
            'r.reserva_preciocosteextras',
            'r.reserva_precioventafinal',
            'r.reserva_preciocostefinal',
            'e.edificio_nom',
            'a.agencia_nom',
            'rg.nombre as regimen_nombre',
            'r.id_edificio'
        ])
            ->get();

        return $reservesResponse->toArray();
    }
    // ---------------------------------- STOPSALES 2.0 ----------------------------------



    //-----------------------------------------------------------------------------------
}

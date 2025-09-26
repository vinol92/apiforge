<?php

namespace App\Models\offices;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Office extends Model
{
    protected $connection = 'usuarios';
    protected $table = 'oficinas';

    //Obtener todas las oficinas desde la base de datos backnet.
    public function fetchAllOfficesFromBacknet(): array
    {
        $officesResponse = $this->all();
        return $officesResponse->toArray();
    }

    //---------------------------------- STOPSALES 2.0 ----------------------------------

    //Obtener todas las oficinas desde la base de datos usuarios.
    public function fetchAllOfficesFromAndromeda(): array
    {
        $officesResponse = $this->select(['id', 'oficina', 'codigo', 'id_viest_zn2'])->get();
        return $officesResponse->toArray();
    }
    //-----------------------------------------------------------------------------------
    //---------------------------------- INTEGRACIONES ----------------------------------
    // Método estático para obtener el array de oficinas
    public static function getOfficeArray($office)
    {
        return match ($office) {
            1 => [1],
            2 => [3],
            3 => [2],
            4 => [0, 4, 5, 6, 49, 7, 8, 9],
            6 => [8],
            7 => [5],
            8 => [6],
            9 => [2],
            10 => [9],
            11 => [7],
            default => [$office],
        };
    }

    // Método estático para obtener el array de oficinas backnet
    public static function getOfficeBacknetArray($office)
    {
        return match ($office) {
            4 => [4, 5, 6, 7, 8, 9, 10, 11, 98],
            default => [$office],
        };
    }
}
 // // Obtener el array de oficinas
        // $ar_office = Office::getOfficeArray($office);

        // // Obtener el array de oficinas backnet
        // $ar_office_backnet = Office::getOfficeBacknetArray($office);
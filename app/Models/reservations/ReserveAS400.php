<?php

namespace App\Models\reservations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReserveAS400 extends Model
{
    //---------------------------------- INTEGRACIONES ----------------------------------
    protected $connection = 'odbc';
    protected $reserveTable;
    //public $timestamps = false; 

    public function __construct()
    {
        parent::__construct();
        $this->reserveTable = env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST');
    }
    public function updateExternalBuilding(string $agencyCode, string $reservationReference, string $systemHub, string $externalBuildingCode,  string $newId): bool
    {
        // Realiza el update directamente
        $updated = DB::connection('odbc_escritura')
            ->table(env('DB2_RESERVATION_TABLE', 'SIDE_INT.RECEP_ST'))
            ->where('GHTTOO', $agencyCode)
            ->where('GHIDNU', $reservationReference)
            ->where('GHEDIG', $externalBuildingCode)
            ->where('SISTEMA', $systemHub)
            ->update([
                'GHEDI' => '0',
                'GHEDIG' => $newId,
            ]);

        return $updated > 0;
    }
}
    //-----------------------------------------------------------------------------------
 // public function editExternalBuilding(
    //     string $agencyCode,
    //     string $reservationReference,
    //     string $systemHub,
    //     string $externalBuildingCode,
    //     string $newId
    // ): array {
    //     $update = DB::connection($this->connection)
    //         ->table($this->reserveTable)
    //         ->where('GHTTOO', $agencyCode)
    //         ->where('GHIDNU', $reservationReference)
    //         ->where('GHEDIG', $externalBuildingCode)
    //         ->where('SISTEMA', $systemHub)
    //         ->update([
    //             'GHEDI' => '0',
    //             'GHEDIG' => $newId,
    //         ]);

    //     return [
    //         'success' => $update > 0,
    //         'message' => $update > 0 ? 'Cambio realizado correctamente' : 'No se encontró ninguna reserva que actualizar',
    //     ];
    // }
<?php

namespace App\Http\Controllers\accommodations;

use App\Http\Controllers\Controller;
use App\Models\accommodations\AccommodationMigration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccommodationMigrationController extends Controller
{
    public function getOldRecords(Request $request)
    {
        try {
            // Obtener todos los registros de la tabla antigua
            $records = AccommodationMigration::on('parodeventas')->get();

            // Mapear los datos al formato esperado por la tabla nueva
            $mappedRecords = $records->map(function ($record) {
                return [
                    'building_id' => $record->edificio,
                    'building_origin' => 'as400',
                    'accommodation_code' => $record->acomodacion,
                    'accommodation_comment' => $record->comentario,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            });

            return response()->json([
                'status' => 'success',
                'data' => $mappedRecords,
                'message' => 'Registros obtenidos con éxito',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error al obtener los registros: ' . $e->getMessage(),
            ], 500);
        }
    }
}

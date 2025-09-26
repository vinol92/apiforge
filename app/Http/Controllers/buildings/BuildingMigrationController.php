<?php

namespace App\Http\Controllers\buildings;

use App\Http\Controllers\Controller;
use App\Models\buildings\BuildingMigration;
use Illuminate\Http\Request;

class BuildingMigrationController extends Controller
{
    public function getOldRecords(Request $request)
    {
        try {
            // Obtener todos los registros de la tabla antigua
            $records = BuildingMigration::on('parodeventas')->get();

            // Mapear los datos al formato esperado por la tabla nueva
            $mappedRecords = $records->map(function ($record) {
                // Determinar si el comentario contiene "IMPORTANTE" o "YIELD"
                $isImportant = stripos($record->txt, 'IMPORTANTE') !== false ||
                    stripos($record->txt, 'YIELD') !== false;

                return [
                    'building_id' => $record->id_edificio,
                    'building_origin' => 'as400',
                    'comments' => $record->txt,
                    'important' => $isImportant,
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

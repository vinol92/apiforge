<?php

namespace App\Http\Controllers\buildings;

use App\Http\Controllers\Controller;
use App\Models\buildings\BuildingMigrationAGP;
use Illuminate\Http\Request;

class BuildingMigrationAGPController extends Controller
{
    public function getOldRecords(Request $request)
    {

        try {
            // Obtener todos los registros de la tabla antigua
            $records = BuildingMigrationAGP::on('paroventas')->get();

            // Mapear los datos al formato esperado por la tabla building_comments
            $mappedRecords = $records->flatMap(function ($record) {
                $results = [];

                // Priorizar comentariortf, luego comentariotxt
                $comment = !empty(trim($record->comentariortf)) ? $record->comentariortf : $record->comentariotxt;

                // Omitir el registro si ambos comentarios están vacíos
                if (empty(trim($comment))) {
                    return $results;
                }

                // Detectar si el comentario es un RTF vacío (solo formato, sin texto significativo)
                if (!empty($record->comentariortf) && preg_match('/^\\s*{\\\\rtf1.*?\\\\viewkind4\\\\uc1\\\\pard.*?\\\\par\\s*}\\s*$/s', trim($comment))) {
                    return $results;
                }

                // Determinar si el comentario contiene "OJO", "IMPORTANTE" o "NOTA IMPORTANTE"
                $isImportant = stripos($comment, 'OJO') !== false ||
                    stripos($comment, 'IMPORTANTE') !== false ||
                    stripos($comment, 'NOTA IMPORTANTE') !== false;

                // Crear registro para idAS400A si no es nulo, vacío, 0 ni 99999
                if (!empty($record->idAS400A) && $record->idAS400A != 0 && $record->idAS400A != 99999) {
                    $results[] = [
                        'building_id' => $record->idAS400A,
                        'building_origin' => 'as400',
                        'comments' => $comment,
                        'important' => $isImportant,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Crear registro para idAS400B si no es nulo, vacío, 0 ni 99999
                if (!empty($record->idAS400B) && $record->idAS400B != 0 && $record->idAS400B != 99999) {
                    $results[] = [
                        'building_id' => $record->idAS400B,
                        'building_origin' => 'as400',
                        'comments' => $comment,
                        'important' => $isImportant,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Crear registro para idBacknet si no es nulo, vacío, 0 ni 99999
                if (!empty($record->idBacknet) && $record->idBacknet != 0 && $record->idBacknet != 99999) {
                    $results[] = [
                        'building_id' => $record->idBacknet,
                        'building_origin' => 'backnet',
                        'comments' => $comment,
                        'important' => $isImportant,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                return $results;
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

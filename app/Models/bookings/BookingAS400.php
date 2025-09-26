<?php

namespace App\Models\bookings;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Facades\Log;

class BookingAS400 extends Model
{
    protected $connection = 'odbc'; 

    public function __construct()
    {
        parent::__construct();
    }

    public function fetchBookPendingXMLByBuildingIdsFromAS400(string $idsBuildings)
    {
        $ids = explode(',', $idsBuildings);

        if (empty($ids)) {
            return [];
        }

        $query = DB::connection('odbc')->table('SIDE01F.VIRH AS h')
            ->selectRaw("
                h.rhrefs, 
                CASE 
                    WHEN h.RHAB = 'A' THEN 'Activa' 
                    WHEN h.RHAB = 'B' THEN 'Cancelada' 
                END AS ESTADO_ACTUAL, 
                h.FECULT, e.INFECI, h.rhedif, h.rham, l.FCONF,
                CASE
                    WHEN h.RHAM = 'A' THEN 'C'
                    WHEN h.RHAM = 'M' AND l.FCONF IS NOT NULL AND l.FCONF != '' THEN 'M'
                    ELSE 'A'
                END AS Estado
            ")
            ->leftJoin('side01f.virv AS v', function($join) {
                $join->on('h.rhrefs', '=', 'v.rvrefs')
                    ->on('h.rhlin', '=', 'v.rvlin')
                    ->where(function($query) {
                        $query->where('v.rvab', '<>', 'B')
                            ->orWhere(function($query) {
                                $query->where('v.rvab', '=', 'B')
                                    ->where('h.rhab', '=', 'B');
                            });
                    });
            })
            ->join('SIDE01F.VIESTAS1 AS e', function($join) {
                $join->on('e.INCOD', '=', 'h.rhedif')
                    ->where('h.FECULT', '>=', 'e.INFECI');
            })
            ->leftJoin(DB::raw('(SELECT reserva, linea, MAX(fechconf) AS fconf, MAX(lote) AS lote 
                                FROM SIDE01F.VIRHLOTE 
                                WHERE fechconf IS NOT NULL 
                                GROUP BY reserva, linea) AS l'), function($join) {
                $join->on('h.rhrefs', '=', 'l.reserva')
                    ->on('h.rhlin', '=', 'l.linea');
            })
            ->whereIn('h.rhedif', $ids)
            ->where(function($query) {
                $query->where('h.RHEXTR', '=', 'E')
                    ->orWhere('h.RHEXTR', '=', 'S');
            })
            ->orderBy('h.rhedif')
            ->orderBy('h.rhrefs');

        //Log::info('SQL Query:', ['query' => $query->toSql()]);
        //Log::info('Bindings:', ['bindings' => $ids]);

        try {
            $results = $query->get();
        } catch (Exception $e) {
            Log::error('SQL Error:', ['error' => $e->getMessage()]);
            return [];
        }

        if ($results->isEmpty()) {
            Log::info('No se encontraron resultados.');
        }

        return $results->toArray();
    }
}

<?php

namespace App\Models\fees;

use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FeeAS400 extends Model
{
    use FormatTrait;
    protected $connection = 'odbc';

    //---------------------------------- STOPSALES 2.0 ----------------------------------
    // Obtener tarifas por ide de edificio, id acomodacion, fecha de entrada y de salida
    public function fetchFeesByBuildingAndAccAndDatesFromAS400($idBuilding, $idAcco, $dateIn, $dateOut, $officeCode): array
    {
        $idAccoArray = explode(',', $idAcco);

        $feesResponse = $this->from('sidetarf.SITITT as s')
            ->leftJoin('side01f.vito as v', 's.tittto', '=', 'v.t0codto')
            ->leftJoin('side01f.siacom as sa', 's.titedi', '=', 'sa.h0cod')
            ->leftJoin('side01f.vitoas4 as va', function ($join) use ($officeCode) {
                $join->on('v.t0codto', '=', 'va.XMLCODT')
                    ->where('va.xmlusu', '=', $officeCode);
            })
            ->selectRaw("
                s.titcrt AS titcrt,
                MIN(s.titcom) AS titcom,
                MIN(s.titedi) AS h0cod,
                MIN(s.titffi) AS titffi,
                MIN(s.titfin) AS titfin,
                v.t0codto AS t0codto,
                v.t0dento1 AS t0dento1,
                va.XMLD1 AS email1,
                va.XMLD2 AS email2,
                va.XMLD3 AS email3,
                va.XMLD4 AS email4,
                va.XMLD5 AS email5
            ")
            ->where('s.titfin', '<=', $dateOut)
            ->where('s.titffi', '>=', $dateIn)
            ->where('s.titedi', $idBuilding)
            ->whereIn('sa.aco1', $idAccoArray)
            ->groupBy('s.titcrt', 'v.t0codto', 'v.t0dento1', 'va.XMLD1', 'va.XMLD2', 'va.XMLD3', 'va.XMLD4', 'va.XMLD5')
            ->orderBy('s.titcrt', 'DESC')
            ->get()
            ->toArray();

        return $this->prepareArrayForJson($feesResponse);
    }

    //-----------------------------------------------------------------------------------

}

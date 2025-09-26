<?php

namespace App\Models\fees;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FeeBacknet extends Model
{
    protected $connection = 'backnet';
    protected $table = '197_tarifas';

    //Obtener tarifas por contrato desde la base de datos de backnet
    public function fetchFeesByContractIdFromBacknet(int $contractId): array
    {
        $query = $this->from('197_tarifas as t')
            ->join('197_contratos_compra as c', 't.id_contrato_compra', '=', 'c.id_contrato_compra')
            ->where('t.id_contrato_compra', '=', $contractId);

        $ratesResponse = $query->select([
            't.*',
            'c.contrato_nombre',
        ])->get();

        return $ratesResponse->toArray();
    }
    //---------------------------------- STOPSALES 2.0 ----------------------------------
    // Obtener tarifas por ide de edificio, id acomodacion, fecha de entrada y de salida
    public function fetchFeesByBuildingAndAccAndDatesFromBacknet($idBuilding, $idAcco, $dateIn, $dateOut, $idContracts = null): array
    {
        $accos = array_map('trim', explode(',', $idAcco));

        // Preparar array de contratos si se proporciona
        $contracts = $idContracts !== null ? array_map('trim', explode(',', $idContracts)) : null;

        $query = $this->from('197_tarifas as t')
            ->join('197_tipotarifas as tt', 'tt.id_tipotarifa', '=', 't.id_tipotarifa')
            ->join('197_contratos_compra as cc', 'cc.id_contrato_compra', '=', 't.id_contrato_compra')
            ->join('197_periodos as p', 'p.id_contrato_compra', '=', 'cc.id_contrato_compra')
            ->join('197_acomod as a', 'a.id_edificio', '=', 'cc.id_producto')
            ->join('197_agencies as ag', function ($join) {
                $join->on('ag.id_tipotar', '=', 'tt.id_tipotarifa')
                    ->where('ag.agencia_actiu', 1);
            })
            ->select(
                't.id_tarifa',
                'tt.tipotarifa_nombre',
                'cc.id_producto',
                't.id_contrato_compra',
                'ag.id_agencia',
                'ag.agencia_nom',
                'ag.agencia_email',
                DB::raw('MAX(p.periodo_datai) AS periodo_datai'),
                DB::raw('MIN(p.periodo_dataf) AS periodo_dataf')
            )
            ->where('cc.contrato_borrado', 0)
            ->where('cc.contrato_activo', 1)
            ->where('cc.editable_extranet', 0)
            ->where('t.tarifa_borrada', 0)
            ->where('cc.id_producto', $idBuilding)
            ->whereIn('a.id_acomod', function ($subquery) use ($accos) {
                $subquery->select('id_acomod')
                    ->from('197_acomod')
                    ->whereIn('acomod_cod', $accos);
            })
            ->where('t.tarifa_datai', '<=', $dateIn)
            ->where('t.tarifa_dataf', '>=', $dateOut);

        // Añadir condición para contratos si se proporcionan
        if ($contracts !== null) {
            $query->whereIn('t.id_contrato_compra', $contracts);
        }

        $query = $query->groupBy(
            't.id_tarifa',
            'tt.tipotarifa_nombre',
            'cc.id_producto',
            't.id_contrato_compra',
            'ag.id_agencia',
            'ag.agencia_nom',
            'ag.agencia_email'
        )
            ->orderBy('t.id_tarifa', 'DESC')
            ->get()
            ->toArray();

        return $query;
    }





    //-----------------------------------------------------------------------------------
}

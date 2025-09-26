<?php

namespace App\Models\periods;

use Illuminate\Database\Eloquent\Model;

class PeriodBacknet extends Model
{
    protected $connection = 'backnet';
    protected $table = '197_periodos';

    // Obtener la relación entre periodos y contratos_compra mediante nombre de contrato desde la base de datos backnet
    public function fetchPeriodsbyContractNameFromBacknet(?string $contractName = null, int $limit = 500): array
    {
        $query = $this->from('197_periodos as p')
            ->join('197_contratos_compra as c', 'p.id_contrato_compra', '=', 'c.id_contrato_compra');

        if (!empty($contractName)) {
            $query->whereRaw('LOWER(c.contrato_nombre) LIKE ?', ['%' . strtolower($contractName) . '%']);
        }
        // Obtener el rango de fechas (un año atrás hasta hoy y fechas futuras)
        //  $oneYearAgo = now()->subYear()->startOfDay()->toDateString(); // Fecha de un año atrás
        $startOfYear = now()->startOfYear()->toDateString(); // filtra del año de hoy en adelante
        $query->where('p.periodo_datai', '>=', $startOfYear);

        // $query->limit($limit);

        $periodsResponse = $query->select([
            'p.id_periodo',
            'p.id_contrato_compra',
            'p.periodo_datai',
            'p.periodo_dataf',
            'p.periodo_release',
            'p.periodo_estancia',
            'p.periodo_original',
            'p.tag',
            'c.contrato_nombre', // Traemos el nombre del contrato de compra
        ])
            ->get();

        return $periodsResponse->toArray();
    }

    // Obtener la relación entre periodos y contratos_compra mediante id_contrato_compra desde la base de datos backnet
    public function fetchPeriodsByContractIdFromBacknet(int $contractId): array
    {
        $query = $this->from('197_periodos as p')
            ->join('197_contratos_compra as c', 'p.id_contrato_compra', '=', 'c.id_contrato_compra')
            ->where('p.id_contrato_compra', '=', $contractId);

        $periodsResponse = $query->select([
            'p.id_periodo',
            'p.id_contrato_compra',
            'p.periodo_datai',
            'p.periodo_dataf',
            'p.periodo_release',
            'p.periodo_estancia',
            'p.periodo_original',
            'p.tag',
            'c.contrato_nombre',
        ])->get();

        return $periodsResponse->toArray();
    }
    // ---------------------------------- STOPSALES 2.0 ----------------------------------



    //-------------------------------------------------------------------------------------------

}

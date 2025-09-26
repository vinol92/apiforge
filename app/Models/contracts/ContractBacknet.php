<?php

namespace App\Models\contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ContractBacknet extends Model
{
    protected $connection = 'backnet';
    protected $table = '197_contratos_compra';

    //---------------------------------- STOPSALES 2.0 ----------------------------------

    //Obtener contratos por id de contrato desde backnet
    public function fetchContractByIdFromBacknet(int $idContract, int $limit = 5): array
    {
        $query = $this->from('197_contratos_compra as c')
            ->join('197_edificios as e', 'c.id_producto', '=', 'e.id_edificio')
            ->select([
                'e.id_edificio',
                'e.id_proveedor',
                'e.edificio_nom',
                'e.id_cadhotel',
                'e.id_zona',
                'e.id_provincia',
                'e.as400cupo',
                'c.id_contrato_compra',
                'c.contrato_nombre',
                'c.contrato_datai',
                'c.contrato_dataf',
                'c.contrato_activo',
            ])
            ->where('c.id_contrato_compra', $idContract)
            ->limit($limit);

        $buildingsResponse = $query->get();

        return $buildingsResponse->toArray();
    }
    // Obtener contratos por id de edificio,id acomodacion,fecha de entrada y fecha de salida
    // public function fetchContractsByBuildingAndAccoAndDatesFromBacknet($idBuilding, $idAcco, $dateIn, $dateOut): array
    // {
    //     // Convertir el string de acomodaciones (separado por comas) a un arreglo
    //     $accos = array_map('trim', explode(',', $idAcco));

    //     $query = $this->from('197_contratos_compra as cc')
    //         ->join('197_acomods_contrato as ac', 'cc.id_contrato_compra', '=', 'ac.id_contrato_compra')
    //         ->join('197_acomod as a', 'ac.id_acomod', '=', 'a.id_acomod')
    //         ->join('197_edificios as e', 'a.id_edificio', '=', 'e.id_edificio')
    //         ->select(
    //             'cc.id_contrato_compra',
    //             'cc.contrato_nombre',
    //             'e.id_edificio',
    //             'cc.contrato_datai',
    //             'cc.contrato_dataf',
    //             'a.id_acomod',
    //             'a.acomod_cod',
    //             'ac.nombre as acomods_contrato'
    //         )

    //         ->where('e.id_edificio', $idBuilding)
    //         ->whereIn('a.acomod_cod', $accos)
    //         ->where('cc.contrato_datai', '<=', $dateIn)
    //         ->where('cc.contrato_dataf', '>=', $dateOut)
    //         ->where('cc.contrato_borrado', 0)   // Nueva condición
    //         ->where('cc.contrato_activo', 1)    // Nueva condición
    //         ->where('cc.editable_extranet', 1)
    //         ->groupBy(
    //             'cc.id_contrato_compra',
    //             'cc.contrato_nombre',
    //             'cc.id_producto',
    //             'cc.contrato_datai',
    //             'cc.contrato_dataf',
    //             'e.id_edificio',
    //             'a.id_acomod',
    //             'a.acomod_cod',
    //             'ac.nombre'
    //         )
    //         ->orderByDesc('cc.id_contrato_compra');

    //     $contractsResponse = $query->get();
    //     return $contractsResponse->toArray();
    // }


    public function fetchContractsByBuildingAndAccoAndDatesFromBacknet($idBuilding, $idAcco, $dateIn, $dateOut): array
    {
        // Convertir el string de acomodaciones (separado por comas) a un arreglo
        $accos = array_map('trim', explode(',', $idAcco));

        // Buscar los id_acomod asociados a los acomod_cod proporcionados
        $idAcomods = $this->from('197_acomod')
            ->whereIn('acomod_cod', $accos)
            ->pluck('id_acomod')
            ->toArray();

        // Consulta principal usando los id_acomod encontrados
        $query = $this->from('197_contratos_compra as cc')
            ->join('197_acomods_contrato as ac', 'cc.id_contrato_compra', '=', 'ac.id_contrato_compra')
            ->join('197_acomod as a', 'ac.id_acomod', '=', 'a.id_acomod')
            ->join('197_mercados as m', 'cc.id_mercado', '=', 'm.id_mercado') // Nueva unión con 197_mercados
            ->selectRaw('
            cc.id_contrato_compra, 
            CONCAT(cc.contrato_nombre, " (", COALESCE(m.mercado_nombre, ""), ")") AS contrato_nombre, 
            cc.id_producto, 
            cc.contrato_datai, 
            cc.contrato_dataf,
            ac.id_acomod
            ')
            //,
            //GROUP_CONCAT(DISTINCT ac.id_acomod ORDER BY ac.id_acomod ASC) AS id_acomods, 
            //GROUP_CONCAT(DISTINCT a.acomod_cod ORDER BY a.acomod_cod ASC) AS codigos, 
            //GROUP_CONCAT(DISTINCT ac.nombre ORDER BY ac.nombre ASC) AS nombres
            ->where('cc.contrato_borrado', 0)
            ->where('cc.contrato_activo', 1)
            ->where('cc.editable_extranet', 0)
            ->where('cc.contrato_datai', '<=', $dateIn)
            ->where('cc.contrato_dataf', '>=', $dateOut)
            ->where('cc.id_producto', $idBuilding)
            ->whereIn('ac.id_acomod', $idAcomods)
            ->groupBy(
                'cc.id_contrato_compra',
                'cc.contrato_nombre',
                'm.mercado_nombre', // Agregar mercado_nombre al groupBy
                'cc.id_producto',
                'cc.contrato_datai',
                'cc.contrato_dataf',
                'ac.id_acomod'
            )
            ->orderByDesc('cc.id_contrato_compra');

        $contractsResponse = $query->get();
        return $contractsResponse->toArray();
    }

    //obtener contratos por rwegimen
    public function fetchContractsByBuildingAccoDatesAndRegimen(
        $idBuilding,
        $idAcco,
        $dateIn,
        $dateOut,
        $regCodes
    ): array {
        $accos = array_map('trim', explode(',', $idAcco));
        $regimeCodes = array_map('trim', explode(',', $regCodes));

        $idAcomods = $this->from('197_acomod')
            ->whereIn('acomod_cod', $accos)
            ->pluck('id_acomod')
            ->toArray();

        $query = $this->from('197_contratos_compra as cc')
            ->join('vw_contrato_regimenes as cr', function ($join) use ($regimeCodes) {
                $join->on('cc.id_contrato_compra', '=', 'cr.id_contrato_compra')
                    ->whereIn('cr.codigo_regimen', $regimeCodes);
            })
            ->join('vw_contratos_regimen_con_precio as crcp', function ($join) use ($regimeCodes) {
                $join->on('cc.id_contrato_compra', '=', 'crcp.id_contrato_compra')
                    ->on('crcp.codigo_regimen', '=', 'cr.codigo_regimen')
                    ->whereIn('crcp.codigo_regimen', $regimeCodes)
                    ->where('crcp.con_precios', 1);
            })
            ->join('197_acomods_contrato as ac', 'cc.id_contrato_compra', '=', 'ac.id_contrato_compra')
            ->join('197_mercados as m', 'cc.id_mercado', '=', 'm.id_mercado') // Nueva unión con 197_mercados
            ->selectRaw('
                cc.id_contrato_compra,
                CONCAT(cc.contrato_nombre, " (", COALESCE(m.mercado_nombre, ""), ")") AS contrato_nombre,
                cc.id_producto,
                cc.contrato_datai,
                cc.contrato_dataf,
                crcp.codigo_regimen,
                crcp.cod_regimen_stps,
                cr.nombre_regimen,
                ac.id_acomod
            ')
            ->where('cc.contrato_borrado', 0)
            ->where('cc.contrato_activo', 1)
            ->where('cc.editable_extranet', 0)
            ->where('cc.contrato_datai', '<=', $dateIn)
            ->where('cc.contrato_dataf', '>=', $dateOut)
            ->where('cc.id_producto', $idBuilding)
            ->whereIn('ac.id_acomod', $idAcomods)
            ->orderByDesc('cc.id_contrato_compra');

        return $query->get()->toArray();
    }


    //---------------------------------------------------------------------------------------

    //Obtener contraros por edificio
    public function fetchContractsByBuildingFromBacknet(array $idsEdificios): array
    {
        $buildingsResponse = $this->from('vw_edificios_ext as e')
            ->select([
                'e.id_edificio',
                'e.edificio_nom',
                'c.id_contrato_compra',
                'c.contrato_datai',
                'c.contrato_dataf',
                'c.contrato_data_modif',
                'c.contrato_nombre',
                'm.mercado_nombre'
            ])
            ->join('197_contratos_compra as c', 'e.id_edificio', '=', 'c.id_producto')
            ->join('197_mercados as m', 'm.id_mercado', '=', 'c.id_mercado')
            ->where('c.contrato_borrado', false)  // Mantiene la lógica original
            ->where('c.contrato_activo', true)
            ->where('c.editable_extranet', false)
            ->where('c.contrato_dataf', '>=', DB::raw('CURRENT_DATE()'))
            ->whereIn('e.id_edificio', $idsEdificios)
            ->groupBy([
                'e.id_edificio',
                'e.edificio_nom',
                'c.id_contrato_compra',
                'c.contrato_datai',
                'c.contrato_dataf',
                'c.contrato_data_modif',
                'c.contrato_nombre',
                'm.mercado_nombre'
            ])
            ->get()->toArray();
        return $buildingsResponse;
    }
    //obtener contratos no activos por id de edificio
    public function fetchOffContractsByBuildingFromBacknet(int $idEdificio): array
    {
        $buildingsResponse = $this->from('vw_edificios_ext as e')
            ->select([
                'e.id_edificio',
                'c.id_contrato_compra',
                'c.contrato_Activo',
                'c.contrato_borrado',
                'c.contrato_datai',
                'c.contrato_dataf',
                'c.contrato_data_modif',
                'c.contrato_nombre'
            ])
            ->leftJoin('197_contratos_compra as c', 'e.id_edificio', '=', 'c.id_producto')
            ->where('e.id_edificio', $idEdificio)
            ->where('c.contrato_borrado', false)
            ->where('c.contrato_Activo', false) // NOT contrato_Activo
            ->get()
            ->toArray();

        return $buildingsResponse;
    }


    //---------------------------------------------------------------------------------------

}

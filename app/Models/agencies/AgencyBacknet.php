<?php

namespace App\Models\agencies;

use Illuminate\Database\Eloquent\Model;

class AgencyBacknet extends Model
{
    protected $connection = 'backnet';
    protected $table = '197_agencies';

    //----------------------------------------------------------------------

    //Obtener todas las agencias
    public function fetchAllAgencies()
    {
        $query = $this->from('197_agencies as a')
            ->join('197_paises as p', 'a.id_pais', '=', 'p.id_pais')
            ->select([
                'a.id_agencia',
                'a.agencia_nom',
                'a.agencia_dir',
                'a.agencia_cp',
                'a.agencia_ciutat',
                'a.id_pais',
                'p.pais_nom',
                'a.agencia_cif',
                'a.agencia_tel',
                'a.agencia_email',
            ]);
        $agenciesResponse = $query->get();

        return $agenciesResponse->toArray();
    }

    //----------------------------------------------------------------------

}

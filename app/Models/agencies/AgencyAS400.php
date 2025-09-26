<?php

namespace App\Models\agencies;

use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;

class AgencyAS400 extends Model
{
    use FormatTrait;

    protected $connection = 'odbc';
    protected $table = 'SIDE01F.VITO';

    //----------------------------------------------------------------------

    // Obtener agencias por id 
    public function fetchAgenciesById(?int $code = null)
    {
        $query = $this->query()->select('T0CODTO AS TO_CODE', 'T0DENTO1 AS TO_NAME')
            ->where('T0TIP', '<>', 'B');
        if (!empty($code)) {
            $query->where('T0CODTO', $code);
        }
        $buildingsResponse = $query->orderBy('T0CODTO')->get();

        return $this->prepareArrayForJson($buildingsResponse->toArray());
    }

    //----------------------------------------------------------------------


}

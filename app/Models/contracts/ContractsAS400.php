<?php

namespace App\Models\contracts;

use App\Traits\FormatTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ContractsAS400 extends Model
{
    use FormatTrait;

    protected $connection = 'odbc';
    protected $table = 'side01f.viest_zn3';

    //---------------------------------- STOPSALES 2.0 ----------------------------------
    //Obtener contraros por id de edificio
    public function fetchContractsByBuildingFromAS400(array $idsEdificios): array
    {
        if (empty($idsEdificios)) {
            return [];
        }

        $query = $this
            ->select([
                'H0COD AS building_code',
                'H0NOM AS building_name',
                'TITFIN AS contract_start_date',
                'TITFFI AS contract_end_date',
                'TITCOM AS contract_comment',
            ])
            ->join('SIDETARF.SITITT', 'H0COD', '=', 'TITEDI')
            ->where('TITFFI', '>=', now()->toDateString())
            ->whereIn('H0COD', $idsEdificios)
            ->groupBy('H0COD', 'H0NOM', 'TITFIN', 'TITFFI', 'TITCOM')
            ->get()
            ->toArray();

        return $this->prepareArrayForJson($query);
    }
    //PROBAR
    // Obtener contratos por id de edificio,id acomodacion,fecha de entrada y fecha de salida
    public function fetchContractsByBuildingAndAccoAndDatesFromAS400($idBuilding, $idAcco, $dateIn, $dateOut): array
    {
        // Convertir el string de acomodaciones (separado por comas) a un arreglo
        $accos = array_map('trim', explode(',', $idAcco));

        // Realizar la consulta a la tabla correcta y traer los datos necesarios
        $query = $this->from('sidetarf.SITITE')
            ->leftJoin('side01f.siacom', 'tieedi', '=', 'h0cod')
            ->select(
                'tiecrt',
                'tiecom',
                'h0cod',
                'tieffi',
                'tiefin',
                'aco1',
                'desac1'
            )
            ->where('tiefin', '<=', $dateIn)
            ->where('tieffi', '>=', $dateOut)
            ->where('tieedi', $idBuilding)
            ->whereIn('aco1', $accos)
            ->get()
            ->toArray();



        // Agrupar los resultados por 'tiecrt' y obtener el primero por 'desac1' ascendente
        $groupedContracts = [];
        foreach ($query as $contract) {
            $groupedContracts[$contract['tiecrt']][] = $contract;  // Usar array en lugar de objeto
        }

        // Aplicar la lógica de ROW_NUMBER() para quedarnos solo con el primer registro de cada grupo
        $finalContracts = [];
        foreach ($groupedContracts as $contracts) {
            usort($contracts, function ($a, $b) {
                return strcmp($a['desac1'], $b['desac1']);  // Ordenar por 'desac1' ascendente
            });
            $finalContracts[] = $contracts[0];  // Tomar el primer elemento del grupo
        }

        return $this->prepareArrayForJson($finalContracts);
    }

    public function fetchContractsByBuildingAccoDatesAndRegimen(
        $idBuilding,
        $accommodations,
        $dateIn,
        $dateOut,
        $regimeCode
    ): array {
        // Mapear códigos de régimen a sus nombres y condiciones
        $regimeMap = [
            'C' => ['name' => 'C, Pensión completa', 'condition' => 'TEIMPC > 1'],
            'M' => ['name' => 'M, Media pensión', 'condition' => 'TEIMMP > 1'],
            'D' => ['name' => 'D, Solo desayuno', 'condition' => 'TEIMSD > 1'],
            'T' => ['name' => 'T, Todo incluido', 'condition' => 'TEIMAL > 1'],
        ];

        // Validar que el régimen existe
        if (!isset($regimeMap[$regimeCode])) {
            Log::warning("Régimen no válido: $regimeCode");
            return [];
        }

        // Convertir las acomodaciones en un array
        $accos = array_map('trim', explode(',', $accommodations));

        // Construir la consulta para el régimen especificado
        $query = DB::connection('odbc')->table('sidetarf.sitare')
            ->leftJoin('sidetarf.SITITE', function ($join) use ($dateIn, $dateOut) {
                $join->on('sidetarf.sitare.TEEDI', '=', 'sidetarf.SITITE.TIEEDI')
                    ->on('sidetarf.sitare.TECRT', '=', 'sidetarf.SITITE.TIECRT')
                    ->where('sidetarf.SITITE.TIEFIN', '<=', $dateOut)
                    ->where('sidetarf.SITITE.TIEFFI', '>=', $dateIn);
            })
            ->selectRaw("sidetarf.sitare.TEEDI as teedi, 
            sidetarf.sitare.TECRT as tecrt, 
            sidetarf.sitare.TEACO as teaco, 
            sidetarf.sitare.TEFIN as tefin, 
            sidetarf.sitare.TEFFI as teffi, 
            '{$regimeMap[$regimeCode]['name']}' AS reg, 
            sidetarf.SITITE.TIECOM as tiecom")
            ->where('sidetarf.sitare.TEEDI', $idBuilding)
            ->whereIn('sidetarf.sitare.TEACO', $accos)
            ->where('sidetarf.sitare.TETOC', 'A')
            ->where('sidetarf.sitare.TENOC', 1)
            ->where('sidetarf.sitare.TEFFI', '>=', $dateIn)
            ->where('sidetarf.sitare.TEFIN', '<=', $dateOut)
            ->whereRaw($regimeMap[$regimeCode]['condition']);


        // Ejecutar la consulta
        try {
            $results = $query->get()->toArray();
            Log::info("Resultados de la consulta", [
                'results' => $results,
                'query' => $query->toSql(),
                'bindings' => $query->getBindings(),
            ]);
        } catch (\Exception $e) {
            Log::error("Error en la consulta SQL", [
                'error' => $e->getMessage(),
                'query' => $query->toSql(),
                'bindings' => $query->getBindings(),
            ]);
            return [];
        }

        // Registrar información para depuración
        Log::info("Resultados después de consulta", [
            'results' => $results,
            'idBuilding' => $idBuilding,
            'accommodations' => $accommodations,
            'dateIn' => $dateIn,
            'dateOut' => $dateOut,
            'regimeCode' => $regimeCode,
        ]);

        // Devolver todos los registros
        $finalResults = $this->prepareArrayForJson($results);

        Log::info("Resultados después de prepareArrayForJson", [
            'finalResults' => $finalResults,
        ]);
        // Eliminar duplicados por tecrt y quedarse con un solo registro por contrato
        $uniqueByContract = collect($results)->unique('tecrt')->values()->toArray();

        return $finalResults = $this->prepareArrayForJson($uniqueByContract);
    }
    //-------------------------------------------------------------------------------------

}

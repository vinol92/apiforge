<?php

namespace App\Models\buildings;

use Illuminate\Database\Eloquent\Model;

class BuildingMigration extends Model
{
    protected $connection = 'parodeventas';
    protected $table = 'edificios_extras';

    // Desactivar timestamps ya que la tabla antigua no los usa
    public $timestamps = false;

    // Definir los campos de la tabla antigua
    protected $fillable = ['id_edificio', 'txt'];
}

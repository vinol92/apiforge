<?php

namespace App\Models\accommodations;

use Illuminate\Database\Eloquent\Model;

class AccommodationMigration extends Model
{
    protected $connection = 'parodeventas';
    protected $table = 'edificios_acomod_comentarios';

    // Desactivar timestamps ya que la tabla antigua no los usa
    public $timestamps = false;

    // Definir los campos de la tabla antigua
    protected $fillable = ['edificio', 'acomodacion', 'comentario'];
}

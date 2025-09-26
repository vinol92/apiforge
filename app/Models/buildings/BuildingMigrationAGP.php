<?php

namespace App\Models\buildings;

use Illuminate\Database\Eloquent\Model;

class BuildingMigrationAGP extends Model
{
    protected $connection = 'paroventas';
    protected $table = 'hoteles';
    public $timestamps = false;

    protected $fillable = [
        'idBacknet',
        'idAS400A',
        'idAS400B',
        'comentariotxt',
        'comentariortf',
    ];
}

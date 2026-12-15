<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class RecertificationStationSettings extends Model
{
    protected $table = 'recertification_station_settings';

    protected $fillable = [
        'station',
        'detailed_station',
        'status',
    ];
}

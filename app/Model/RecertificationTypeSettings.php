<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class RecertificationTypeSettings extends Model
{
    protected $table = 'recertification_type_settings';

    protected $fillable = [
        'recertification_type',
        'description',
        'purpose',
        'instruction',
        'status',
    ];
}

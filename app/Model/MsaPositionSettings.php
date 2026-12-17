<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaPositionSettings extends Model
{
    protected $table = 'msa_position_settings';

    protected $fillable = ['position', 'status'];
}

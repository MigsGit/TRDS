<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaParameterSettings extends Model
{
    protected $table = 'msa_parameter_settings';

    protected $fillable = ['parameter', 'status'];
}

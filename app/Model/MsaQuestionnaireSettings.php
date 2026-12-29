<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaQuestionnaireSettings extends Model
{
    protected $table = 'msa_questionnaire_settings';

    protected $fillable = ['msa_sample_id', 'parameter_id', 'reference', 'tolerance', 'sort_order', 'status'];

    public function sample()
    {
        return $this->belongsTo(MsaSampleSettings::class, 'msa_sample_id', 'id');
    }

    public function parameter()
    {
        return $this->belongsTo(MsaParameterSettings::class, 'parameter_id', 'id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}

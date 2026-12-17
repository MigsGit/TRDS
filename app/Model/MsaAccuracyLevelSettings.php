<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaAccuracyLevelSettings extends Model
{
    protected $table = 'msa_accuracy_level_settings';

    protected $fillable = ['level', 'tolerance_from', 'tolerance_to', 'remark', 'status'];

    public const REMARKS = ['Very Good', 'Good', 'Disqualified'];

    // e.g. "+/- 0.000 ~ +/- 0.004"
    public function getRangeLabelAttribute()
    {
        return '+/- ' . number_format((float) $this->tolerance_from, 3, '.', '')
            . ' ~ +/- ' . number_format((float) $this->tolerance_to, 3, '.', '');
    }
}

<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaSampleSettings extends Model
{
    protected $table = 'msa_sample_settings';

    protected $fillable = ['msa_no', 'position_id', 'series_id', 'type', 'image', 'status'];

    public const TYPES = ['Magplate', 'Sockets'];

    public function position()
    {
        return $this->belongsTo(MsaPositionSettings::class, 'position_id', 'id');
    }

    public function series()
    {
        return $this->belongsTo(GrrSeriesSettings::class, 'series_id', 'id');
    }
}

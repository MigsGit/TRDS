<?php

namespace App\Model\Disqualification;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class P5QcSampleCheck extends Model
{
    use SoftDeletes;

    protected $table = 'p5_qc_sample_checks';
    protected $guarded = [];
}

<?php

namespace App\Model\Disqualification;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class P7OverallDisposition extends Model
{
    use SoftDeletes;

    protected $table = 'p7_overall_dispositions';
    protected $guarded = [];
}

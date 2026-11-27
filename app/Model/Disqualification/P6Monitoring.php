<?php

namespace App\Model\Disqualification;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class P6Monitoring extends Model
{
    use SoftDeletes;

    protected $table = 'p6_monitorings';
    protected $guarded = [];
}

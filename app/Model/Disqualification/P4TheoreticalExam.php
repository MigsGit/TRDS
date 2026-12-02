<?php

namespace App\Model\Disqualification;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class P4TheoreticalExam extends Model
{
    use SoftDeletes;

    protected $table = 'p4_theoretical_exams';
    protected $guarded = [];
}

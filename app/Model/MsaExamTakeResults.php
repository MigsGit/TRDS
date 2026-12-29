<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaExamTakeResults extends Model
{
    protected $table = 'msa_exam_take_results';

    protected $fillable = ['exam_employee_id', 'take', 'exam_result', 'completed_at'];
}

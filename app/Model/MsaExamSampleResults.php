<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaExamSampleResults extends Model
{
    protected $table = 'msa_exam_sample_results';

    protected $fillable = ['exam_employee_id', 'msa_sample_id', 'take', 'exam_result'];
}

<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaExamAnswers extends Model
{
    protected $table = 'msa_exam_answers';

    protected $fillable = ['exam_id', 'exam_employee_id', 'questionnaire_id', 'take', 'trial', 'answer', 'is_within_tolerance'];
}

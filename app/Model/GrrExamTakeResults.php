<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class GrrExamTakeResults extends Model
{
    protected $table = 'grr_exam_take_results';

    protected $fillable = [
        'exam_employee_id',
        'take',
        'exam_result',
        'completed_at',
    ];

    public function examEmployee()
    {
        return $this->belongsTo(GrrExamEmployees::class, 'exam_employee_id');
    }
}

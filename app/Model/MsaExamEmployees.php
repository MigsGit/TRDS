<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaExamEmployees extends Model
{
    protected $table = 'msa_exam_employees';

    protected $fillable = ['exam_id', 'emp_id', 'exam_status', 'exam_result', 'take', 'superior_notified_at', 'exam_date'];

    public function exam()
    {
        return $this->belongsTo(MsaExamSettings::class, 'exam_id', 'id');
    }

    public function getEmployeeAttribute()
    {
        return $this->hasOne(SystemOneHrisSubcon::class, 'EmpNo', 'emp_id');
    }
}

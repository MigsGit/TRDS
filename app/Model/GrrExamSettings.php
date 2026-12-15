<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrrExamSettings extends Model
{
    use HasFactory;
    protected $fillable = [
        'id',
        'grr_setting_id',
        'ctrl_number',
        'section',
        'emp_id',
        'description',
        'purpose',
        'instructions',
        'venue',
        'conducted_by',
        'checked_by',
        'superior_emp_no',
        'status'
    ];

    // superior_emp_no holds one or more concerned personnel EmpNo values separated by commas
    public function concernedPersonnelList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->superior_emp_no))));
    }

    // checked_by holds one or more EmpNo values separated by commas
    public function checkedByList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->checked_by))));
    }

    public function grrSetting(){
        return $this->belongsTo(GrrSettings::class, 'grr_setting_id');
    }

    public function examEmployees(){
        return $this->hasMany(GrrExamEmployees::class, 'exam_grouping_id')->where('exam_status', '!=', 3);
    }

    public function allExamEmployees(){
        return $this->hasMany(GrrExamEmployees::class, 'exam_grouping_id');
    }
}

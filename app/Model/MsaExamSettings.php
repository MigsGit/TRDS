<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class MsaExamSettings extends Model
{
    protected $table = 'msa_exam_settings';

    protected $fillable = [
        'ctrl_number', 'section', 'series_id', 'position_id', 'msa_sample_id', 'emp_id', 'station', 'venue',
        'conducted_by', 'checked_by', 'description', 'purpose', 'instruction', 'exam_status', 'take',
        'superior_emp_no', 'superior_notified_at', 'status',
    ];

    protected $casts = ['checked_by' => 'array'];

    // superior_emp_no holds one or more concerned personnel EmpNo values separated by commas
    public function concernedPersonnelList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->superior_emp_no))));
    }

    public function employees()
    {
        return $this->hasMany(MsaExamEmployees::class, 'exam_id', 'id');
    }

    public function position()
    {
        return $this->belongsTo(MsaPositionSettings::class, 'position_id', 'id');
    }

    public function sample()
    {
        return $this->belongsTo(MsaSampleSettings::class, 'msa_sample_id', 'id');
    }

    public function series()
    {
        return $this->belongsTo(GrrSeriesSettings::class, 'series_id', 'id');
    }

    public function getEmployeeAttribute()
    {
        return $this->hasOne(SystemOneHrisSubcon::class, 'EmpNo', 'emp_id');
    }
}

<?php

namespace App\Model;

use App\Model\DisqualificationExamResultDetails;
use App\Model\Disqualification\P1PersonnelDisqualification;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisqualificationExamResult extends Model
{
    protected $table = 'disqualification_exam_results';
    protected $connection = 'mysql';

    public function exam_result_details_info(){
        return $this->hasMany(DisqualificationExamResultDetails::class, 'exam_result_id', 'id');
    }

    // Training venue = a detail of the "Venue" dropdown master (kept even if soft-deleted)
    public function training_venue_info(){
        return $this->belongsTo(DropdownMasterDetail::class, 'training_venue', 'id');
    }

    public function disqualification_info(){
        return $this->hasOne(P1PersonnelDisqualification::class, 'control_no', 'disqualification_control_no');
    }

}

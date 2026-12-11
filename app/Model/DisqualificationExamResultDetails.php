<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Model\DisqualificationQuestionnaires;
use Illuminate\Database\Eloquent\Model;

use App\Model\DisqualificationExamResult;

class DisqualificationExamResultDetails extends Model
{
    protected $table = 'disqualification_exam_result_details';
    protected $connection = 'mysql';

    public function exam_result_info(){
        return $this->hasOne(DisqualificationExamResult::class, 'id', 'exam_result_id')->where('status', 0)->where('logdel', 0);
    }

    public function questionnaires_info(){
        return $this->hasOne(DisqualificationQuestionnaires::class, 'id', 'questionnaire_id')->where('status', 0)->where('logdel', 0);
    }
}
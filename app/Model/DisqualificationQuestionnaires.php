<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

use App\Model\DisqualificationQuestionnaireDetails;

class DisqualificationQuestionnaires extends Model
{
    protected $table = 'disqualification_questionnaires';
    protected $connection = 'mysql';

    public function questionnaire_details(){
        return $this->hasMany(DisqualificationQuestionnaireDetails::class, 'questionnaire_id', 'id')->where('status', 0)->where('logdel', 0);
    }
}

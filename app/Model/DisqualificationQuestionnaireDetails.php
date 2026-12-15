<?php

namespace App\Model;


use Illuminate\Database\Eloquent\Model;

use App\Model\DisqualificationQuestionnaires;

class DisqualificationQuestionnaireDetails extends Model
{
    protected $table = 'disqualification_questionnaire_details';
    protected $connection = 'mysql';
    protected $fillable = ['exam_no'];

    public function questionare_title_info(){
        return $this->hasOne(DisqualificationQuestionnaires::class, 'id', 'questionnaire_id')->where('status', 0)->where('logdel', 0);
    }
}

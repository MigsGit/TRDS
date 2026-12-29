<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MakeToleranceNullableOnMsaQuestionnaireSettingsTable extends Migration
{
    // The questionnaire no longer asks for a tolerance (accuracy levels grade the answers)
    public function up()
    {
        if (Schema::hasColumn('msa_questionnaire_settings', 'tolerance')) {
            DB::statement('ALTER TABLE msa_questionnaire_settings MODIFY tolerance VARCHAR(255) NULL');
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

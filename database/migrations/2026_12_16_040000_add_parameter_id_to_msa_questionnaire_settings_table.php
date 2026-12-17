<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddParameterIdToMsaQuestionnaireSettingsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('msa_questionnaire_settings', 'parameter_id')) {
            Schema::table('msa_questionnaire_settings', function (Blueprint $table) {
                // Sockets items only: msa_parameter_settings.id
                $table->unsignedBigInteger('parameter_id')->nullable()->after('msa_sample_id');
            });
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

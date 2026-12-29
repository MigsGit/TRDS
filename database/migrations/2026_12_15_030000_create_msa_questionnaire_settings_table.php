<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaQuestionnaireSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('msa_questionnaire_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('msa_sample_id')->comment('msa_sample_settings.id');
            $table->string('reference');
            $table->string('tolerance');
            $table->unsignedInteger('sort_order')->default(0);

            $table->string('status')
                ->default(0)
                ->comment('0 - Active, 1 - Inactive');

            $table->timestamps();

            $table->index(['msa_sample_id', 'status', 'sort_order'], 'msa_questionnaire_sample_status_order_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('msa_questionnaire_settings');
    }
}

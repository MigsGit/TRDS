<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaExamAnswersTable extends Migration
{
    public function up()
    {
        Schema::create('msa_exam_answers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exam_id')->comment('msa_exam_settings.id');
            $table->unsignedBigInteger('questionnaire_id')->comment('msa_questionnaire_settings.id');
            $table->string('answer');
            $table->boolean('is_within_tolerance')->nullable()->comment('1 - within reference +/- tolerance, 0 - outside, null - could not be checked');
            $table->timestamps();

            $table->unique(['exam_id', 'questionnaire_id'], 'msa_exam_answers_exam_q_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('msa_exam_answers');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTakesToGrrExamTables extends Migration
{
    public function up()
    {
        // Current take (1 - 3) of the employee; a failed take is archived and the exam is retaken
        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->unsignedTinyInteger('take')->default(1)->after('exam_result');
        });

        // Answers belong to a take, so a retake never overwrites the previous answers
        Schema::table('grr_exam_answers', function (Blueprint $table) {
            $table->unsignedTinyInteger('take')->default(1)->after('exam_employee_id');
        });

        // Add the new key first: the FK on exam_employee_id needs a usable index while the old one is dropped.
        Schema::table('grr_exam_answers', function (Blueprint $table) {
            $table->unique(['exam_employee_id', 'take', 'trial', 'questionnaire_id'], 'grr_exam_answers_employee_take_trial_question_unique');
        });

        Schema::table('grr_exam_answers', function (Blueprint $table) {
            $table->dropUnique('grr_exam_answers_employee_trial_question_unique');
        });

        // Result of every finished take (kept as history)
        Schema::create('grr_exam_take_results', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exam_employee_id');
            $table->unsignedTinyInteger('take');
            $table->unsignedTinyInteger('exam_result')->comment('1 - Passed, 2 - Failed');
            $table->timestamp('completed_at')->nullable()->comment('When trial 3 of that take was submitted');
            $table->timestamps();

            $table->unique(['exam_employee_id', 'take'], 'grr_exam_take_results_employee_take_unique');

            $table->foreign('exam_employee_id')
                ->references('id')
                ->on('grr_exam_employees');
        });
    }

    public function down()
    {
        Schema::dropIfExists('grr_exam_take_results');

        Schema::table('grr_exam_answers', function (Blueprint $table) {
            $table->unique(['exam_employee_id', 'trial', 'questionnaire_id'], 'grr_exam_answers_employee_trial_question_unique');
        });

        Schema::table('grr_exam_answers', function (Blueprint $table) {
            $table->dropUnique('grr_exam_answers_employee_take_trial_question_unique');
            $table->dropColumn('take');
        });

        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->dropColumn('take');
        });
    }
}

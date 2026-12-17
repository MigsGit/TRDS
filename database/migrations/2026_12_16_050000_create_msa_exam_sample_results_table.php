<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaExamSampleResultsTable extends Migration
{
    public function up()
    {
        // Passed / Failed of each sample (Magplate, Sockets) of an employee's take, set by the checker
        if (!Schema::hasTable('msa_exam_sample_results')) {
            Schema::create('msa_exam_sample_results', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('exam_employee_id')->comment('msa_exam_employees.id');
                $table->unsignedBigInteger('msa_sample_id')->comment('msa_sample_settings.id');
                $table->unsignedTinyInteger('take');
                $table->unsignedTinyInteger('exam_result')->comment('1 - Passed, 2 - Failed');
                $table->timestamps();

                $table->unique(['exam_employee_id', 'msa_sample_id', 'take'], 'msa_exam_sample_results_unique');
            });
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

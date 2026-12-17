<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP4TheoreticalExamsTable extends Migration
{
    public function up()
    {
        Schema::create('p4_theoretical_exams', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->unique()->comment('p1_personnel_disqualifications.id');
            $table->unsignedBigInteger('exam_result_id')->index()->comment('exam_results.id');
            $table->string('exam_no')->nullable()->comment('disqualification_exam_results.disqualification_control_no');

            // Snapshot of the exam module data (attempt 1 = first take, attempt 2 = second take)
            $table->unsignedBigInteger('first_details_id')->nullable()->comment('exam_result_details.id');
            $table->unsignedTinyInteger('first_result')->nullable()->comment('1-Passed, 0-Failed');
            $table->string('first_incharged')->nullable()->comment('SystemOne EmpNo');
            $table->dateTime('first_date')->nullable();
            $table->unsignedBigInteger('second_details_id')->nullable()->comment('exam_result_details.id');
            $table->unsignedTinyInteger('second_result')->nullable()->comment('1-Passed, 0-Failed');
            $table->string('second_incharged')->nullable()->comment('SystemOne EmpNo');
            $table->dateTime('second_date')->nullable();

            $table->unsignedBigInteger('last_updated_by')->nullable()->comment('db_rapidx.users.id');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p4_theoretical_exams');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExamResultToMsaExamTables extends Migration
{
    public function up()
    {
        // The checker marks each finished take as Passed / Failed (it is not graded automatically)
        if (!Schema::hasColumn('msa_exam_employees', 'exam_result')) {
            Schema::table('msa_exam_employees', function (Blueprint $table) {
                $table->unsignedTinyInteger('exam_result')->nullable()->after('exam_status')->comment('1 - Passed, 2 - Failed');
            });
        }

        // Result of every checked take (kept as history)
        if (!Schema::hasTable('msa_exam_take_results')) {
            Schema::create('msa_exam_take_results', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('exam_employee_id')->comment('msa_exam_employees.id');
                $table->unsignedTinyInteger('take');
                $table->unsignedTinyInteger('exam_result')->comment('1 - Passed, 2 - Failed');
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->unique(['exam_employee_id', 'take'], 'msa_exam_take_results_employee_take_unique');
            });
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

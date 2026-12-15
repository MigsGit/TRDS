<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExamResultToGrrExamEmployeesTable extends Migration
{
    public function up()
    {
        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->unsignedTinyInteger('exam_result')
                ->nullable()
                ->after('exam_status')
                ->comment('NULL - Pending, 1 - Passed, 2 - Failed');
        });
    }

    public function down()
    {
        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->dropColumn('exam_result');
        });
    }
}

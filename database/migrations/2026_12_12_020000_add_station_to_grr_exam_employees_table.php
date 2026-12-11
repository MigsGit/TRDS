<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStationToGrrExamEmployeesTable extends Migration
{
    public function up()
    {
        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->string('station')->nullable();
            $table->string('detailed_station')->nullable();
        });
    }

    public function down()
    {
        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->dropColumn(['station', 'detailed_station']);
        });
    }
}

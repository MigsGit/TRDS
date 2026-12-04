<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConductedCheckedByToGrrExamSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('grr_exam_settings', function (Blueprint $table) {
            $table->string('conducted_by')->nullable()->after('instructions');
            $table->string('checked_by')->nullable()->after('conducted_by');
        });
    }

    public function down()
    {
        Schema::table('grr_exam_settings', function (Blueprint $table) {
            $table->dropColumn(['conducted_by', 'checked_by']);
        });
    }
}

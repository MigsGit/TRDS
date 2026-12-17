<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVenueToGrrExamSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('grr_exam_settings', function (Blueprint $table) {
            $table->string('venue')->nullable()->after('instructions');
        });
    }

    public function down()
    {
        Schema::table('grr_exam_settings', function (Blueprint $table) {
            $table->dropColumn('venue');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToGrrSeriesSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('grr_series_settings', function (Blueprint $table) {
            $table->string('type')->nullable()->after('series_name')->comment('Variable or Attribute');
        });
    }

    public function down()
    {
        Schema::table('grr_series_settings', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
}

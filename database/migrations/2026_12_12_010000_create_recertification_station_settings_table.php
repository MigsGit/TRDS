<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRecertificationStationSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('recertification_station_settings', function (Blueprint $table) {
            $table->id();
            $table->string('station');
            $table->string('detailed_station');
            $table->tinyInteger('status')->default(0)->comment('0-Active | 1-Inactive');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('recertification_station_settings');
    }
}

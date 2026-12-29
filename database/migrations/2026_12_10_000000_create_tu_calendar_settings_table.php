<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTuCalendarSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('tu_calendar_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('section');
            $table->string('recertification_type')->comment('Attributes / Variable');
            $table->unsignedTinyInteger('month')->comment('1 - 12');
            $table->unsignedSmallInteger('year');

            $table->string('status')
                ->default(0)
                ->comment('0 - Active, 1 - Inactive');

            $table->timestamps();

            $table->unique(['section', 'recertification_type', 'month', 'year'], 'tu_calendar_settings_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tu_calendar_settings');
    }
}

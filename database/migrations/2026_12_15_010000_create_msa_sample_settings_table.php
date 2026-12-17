<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaSampleSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('msa_sample_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('position_id')->comment('msa_position_settings.id');
            $table->unsignedBigInteger('series_id')->comment('grr_series_settings.id (type = Variable)');

            $table->string('status')
                ->default(0)
                ->comment('0 - Active, 1 - Inactive');

            $table->timestamps();

            $table->unique(['position_id', 'series_id'], 'msa_sample_settings_position_series_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('msa_sample_settings');
    }
}

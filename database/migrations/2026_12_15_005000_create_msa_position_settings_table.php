<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaPositionSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('msa_position_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('position')->unique();

            $table->string('status')
                ->default(0)
                ->comment('0 - Active, 1 - Inactive');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('msa_position_settings');
    }
}

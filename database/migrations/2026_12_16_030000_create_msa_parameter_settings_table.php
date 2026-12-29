<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaParameterSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('msa_parameter_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('parameter')->unique();

            $table->string('status')
                ->default(0)
                ->comment('0 - Active, 1 - Inactive');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('msa_parameter_settings');
    }
}

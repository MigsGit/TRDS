<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRecertificationTypeSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('recertification_type_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('recertification_type')->unique()->comment('Attributes / Variable');
            $table->text('description')->nullable();
            $table->text('purpose')->nullable();
            $table->text('instruction')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('recertification_type_settings');
    }
}

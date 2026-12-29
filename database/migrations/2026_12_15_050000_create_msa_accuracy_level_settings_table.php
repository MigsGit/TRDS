<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaAccuracyLevelSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('msa_accuracy_level_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('level')->unique()->comment('e.g. Level 1');
            $table->decimal('tolerance_from', 10, 3)->comment('+/- lower bound, e.g. 0.000');
            $table->decimal('tolerance_to', 10, 3)->comment('+/- upper bound, e.g. 0.004');

            $table->string('status')
                ->default(0)
                ->comment('0 - Active, 1 - Inactive');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('msa_accuracy_level_settings');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMsaExamSettingsTable extends Migration
{
    public function up()
    {
        // One examination = one employee taking one series
        Schema::create('msa_exam_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('series_id')->comment('grr_series_settings.id (type = Variable)');
            $table->string('emp_id');
            $table->string('venue');
            $table->unsignedTinyInteger('exam_status')->default(0)->comment('0 - Not started, 3 - Finished');

            $table->string('status')
                ->default(0)
                ->comment('0 - Active, 1 - Inactive');

            $table->timestamps();

            $table->index(['series_id', 'emp_id'], 'msa_exam_settings_series_emp_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('msa_exam_settings');
    }
}

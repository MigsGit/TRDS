<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP5QcSampleChecksTable extends Migration
{
    public function up()
    {
        Schema::create('p5_qc_sample_checks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->unique()->comment('p1_personnel_disqualifications.id');

            $table->unsignedTinyInteger('first_ok')->nullable();
            $table->unsignedTinyInteger('first_ng')->nullable();
            $table->string('first_certified_by')->nullable()->comment('SystemOne EmpNo');
            $table->dateTime('first_date')->nullable();
            $table->unsignedTinyInteger('second_ok')->nullable();
            $table->unsignedTinyInteger('second_ng')->nullable();
            $table->string('second_certified_by')->nullable()->comment('SystemOne EmpNo');
            $table->dateTime('second_date')->nullable();
            $table->unsignedTinyInteger('overall_result')->nullable()->comment('1-Passed, 0-Failed');

            $table->unsignedBigInteger('last_updated_by')->nullable()->comment('db_rapidx.users.id');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p5_qc_sample_checks');
    }
}

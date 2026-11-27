<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP6MonitoringsTable extends Migration
{
    public function up()
    {
        Schema::create('p6_monitorings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->unique()->comment('p1_personnel_disqualifications.id');
            $table->string('employee_quality_card')->nullable()->comment('MH and Technician upload (file name)');
            $table->string('spot_audit_report')->nullable()->comment('QC Inspector upload (file name)');

            // Part 6 is locked once submitted_at is set
            $table->dateTime('monitoring_saved_at')->nullable();
            $table->dateTime('inspection_saved_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->unsignedBigInteger('submitted_by')->nullable()->comment('db_rapidx.users.id');

            $table->unsignedBigInteger('last_updated_by')->nullable()->comment('db_rapidx.users.id');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p6_monitorings');
    }
}

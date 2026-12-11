<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP6MonitoringRowsTable extends Migration
{
    public function up()
    {
        // Operator only: Day 1 to 6, max 10 rows per day. Rows are replaced on every save.
        Schema::create('p6_monitoring_rows', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->index()->comment('p1_personnel_disqualifications.id');
            $table->unsignedTinyInteger('day_no');
            $table->unsignedTinyInteger('row_no');
            $table->date('monitor_date')->nullable();
            $table->time('monitor_time')->nullable();
            $table->string('po_series')->nullable();
            $table->string('sample')->nullable();
            $table->unsignedInteger('accept')->nullable();
            $table->unsignedInteger('reject')->nullable();
            $table->string('mode_of_defect')->nullable();
            $table->string('qc_inspector')->nullable()->comment('SystemOne EmpNo');
            $table->timestamps();

            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p6_monitoring_rows');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP7RejectionLogsTable extends Migration
{
    public function up()
    {
        // History only: rows are added on rejection and never updated or deleted.
        Schema::create('p7_rejection_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->index()->comment('p1_personnel_disqualifications.id');
            $table->unsignedTinyInteger('seq')->comment('1-Immediate Superior, 2-Section Head, 3-LQC Head');
            $table->string('approver_emp_no')->comment('SystemOne EmpNo');
            $table->unsignedBigInteger('rejected_by')->nullable()->comment('db_rapidx.users.id');
            $table->dateTime('rejected_at');
            $table->text('remarks');
            $table->timestamps();

            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p7_rejection_logs');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP7ApproversTable extends Migration
{
    public function up()
    {
        // Three rows per submission. Rows are rewritten each time the LQC Supervisor submits for approval.
        Schema::create('p7_approvers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->index()->comment('p1_personnel_disqualifications.id');
            $table->unsignedTinyInteger('seq')->comment('1-Immediate Superior, 2-Section Head, 3-LQC Head');
            $table->string('approver_emp_no')->comment('SystemOne EmpNo');
            $table->unsignedTinyInteger('status')->default(0)->comment('0-Waiting, 1-Pending, 2-Approved, 3-Rejected');
            $table->unsignedBigInteger('acted_by')->nullable()->comment('db_rapidx.users.id');
            $table->dateTime('acted_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['p1_id', 'seq']);
            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p7_approvers');
    }
}

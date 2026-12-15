<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP7OverallDispositionsTable extends Migration
{
    public function up()
    {
        Schema::create('p7_overall_dispositions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->unique()->comment('p1_personnel_disqualifications.id');
            $table->unsignedTinyInteger('disposition')->nullable()->comment('1-Back to normal operation, 2-Transfer to less critical station, 3-Failed');
            $table->date('recertified_date')->nullable();
            $table->date('transfer_date')->nullable();
            $table->unsignedTinyInteger('approval_status')->default(1)->comment('1-Draft, 2-For Approval, 3-Approved, 4-Rejected (back to LQC Supervisor)');
            $table->dateTime('submitted_at')->nullable();

            // The user who saved the disposition is the LQC Supervisor (automatic)
            $table->unsignedBigInteger('lqc_supervisor_by')->nullable()->comment('db_rapidx.users.id');
            $table->dateTime('lqc_supervisor_at')->nullable();

            $table->unsignedBigInteger('last_updated_by')->nullable()->comment('db_rapidx.users.id');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p7_overall_dispositions');
    }
}

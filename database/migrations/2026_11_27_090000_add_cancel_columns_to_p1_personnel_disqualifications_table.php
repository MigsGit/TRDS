<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCancelColumnsToP1PersonnelDisqualificationsTable extends Migration
{
    public function up()
    {
        // Filled when the record is cancelled (status 8)
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            $table->text('cancel_remarks')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable()->comment('db_rapidx.users.id');
            $table->dateTime('cancelled_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            $table->dropColumn(['cancel_remarks', 'cancelled_by', 'cancelled_at']);
        });
    }
}

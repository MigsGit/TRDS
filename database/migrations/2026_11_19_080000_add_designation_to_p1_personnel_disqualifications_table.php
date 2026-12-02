<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDesignationToP1PersonnelDisqualificationsTable extends Migration
{
    public function up()
    {
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            $table->string('designation')->nullable()->after('station')->comment('qc_slips.position_category: Operator, Inspector, MH, Technician');
        });
    }

    public function down()
    {
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            $table->dropColumn('designation');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSectionToP1PersonnelDisqualificationsTable extends Migration
{
    public function up()
    {
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            $table->string('section')->nullable()->after('station')->comment('qc_slips.section_category at the time of saving, e.g. TSF1');
        });
    }

    public function down()
    {
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            $table->dropColumn('section');
        });
    }
}

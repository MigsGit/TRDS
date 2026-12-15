<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBypassDayLimitToP1PersonnelDisqualificationsTable extends Migration
{
    public function up()
    {
        // Admin switch of Part 6: 1 = more than one day can be saved on the same calendar day
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            if (!Schema::hasColumn('p1_personnel_disqualifications', 'bypass_day_limit')) {
                $table->unsignedTinyInteger('bypass_day_limit')->default(0);
            }
            if (!Schema::hasColumn('p1_personnel_disqualifications', 'bypass_changed_by')) {
                $table->unsignedBigInteger('bypass_changed_by')->nullable()->comment('db_rapidx.users.id');
            }
            if (!Schema::hasColumn('p1_personnel_disqualifications', 'bypass_changed_at')) {
                $table->dateTime('bypass_changed_at')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('p1_personnel_disqualifications', function (Blueprint $table) {
            $table->dropColumn(['bypass_day_limit', 'bypass_changed_by', 'bypass_changed_at']);
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDayColumnsToP6Rows extends Migration
{
    public function up()
    {
        // Part 6 is saved one day at a time. Each row remembers its day, the date it was saved and who saved it.
        Schema::table('p6_monitoring_rows', function (Blueprint $table) {
            if (!Schema::hasColumn('p6_monitoring_rows', 'saved_on')) {
                $table->date('saved_on')->nullable();
            }
            if (!Schema::hasColumn('p6_monitoring_rows', 'saved_by')) {
                $table->unsignedBigInteger('saved_by')->nullable()->comment('db_rapidx.users.id');
            }
        });

        Schema::table('p6_inspection_rows', function (Blueprint $table) {
            if (!Schema::hasColumn('p6_inspection_rows', 'day_no')) {
                $table->unsignedTinyInteger('day_no')->default(1)->after('p1_id');
            }
            if (!Schema::hasColumn('p6_inspection_rows', 'saved_on')) {
                $table->date('saved_on')->nullable();
            }
            if (!Schema::hasColumn('p6_inspection_rows', 'saved_by')) {
                $table->unsignedBigInteger('saved_by')->nullable()->comment('db_rapidx.users.id');
            }
        });
    }

    public function down()
    {
        Schema::table('p6_monitoring_rows', function (Blueprint $table) {
            $table->dropColumn(['saved_on', 'saved_by']);
        });

        Schema::table('p6_inspection_rows', function (Blueprint $table) {
            $table->dropColumn(['day_no', 'saved_on', 'saved_by']);
        });
    }
}

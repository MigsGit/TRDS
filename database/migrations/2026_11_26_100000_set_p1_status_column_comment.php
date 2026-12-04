<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class SetP1StatusColumnComment extends Migration
{
    public function up()
    {
        // The status is only a number from 1 to 9. The meaning of each number is documented in the column comment.
        DB::statement(
            "ALTER TABLE p1_personnel_disqualifications MODIFY status TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT " .
            "'1-Pending, 2-For Counselling, 3-Training & Orientation, 4-Examination Result, 5-QC Sample Check Result, " .
            "6-Monitoring Result/Inspection Result, 7-Overall Disposition, 8-Cancelled, 9-Done'"
        );
    }

    public function down()
    {
        DB::statement("ALTER TABLE p1_personnel_disqualifications MODIFY status TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1-Pending, 2-Done'");
    }
}

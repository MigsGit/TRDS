<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class RenameCtrlNoInDisqualiExamResultsTable extends Migration
{
    // Plain SQL is used because renameColumn() needs doctrine/dbal, which is not installed.
    public function up()
    {
        DB::statement('ALTER TABLE disqualification_exam_results CHANGE training_request_ctrl_no disqualification_control_no VARCHAR(255) NULL');
        DB::statement('ALTER TABLE disqualification_exam_results ADD INDEX disquali_exam_results_control_no_index (disqualification_control_no)');
    }

    public function down()
    {
        DB::statement('ALTER TABLE disqualification_exam_results DROP INDEX disquali_exam_results_control_no_index');
        DB::statement('ALTER TABLE disqualification_exam_results CHANGE disqualification_control_no training_request_ctrl_no VARCHAR(255) NULL');
    }
}

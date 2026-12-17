<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExamDateToExamEmployeesTables extends Migration
{
    public function up()
    {
        foreach (['grr_exam_employees', 'msa_exam_employees'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'exam_date')) {
                Schema::table($tableName, function (Blueprint $table) {
                    // Set by "Edit Examination Date"; the record's created date is used while this is empty
                    $table->date('exam_date')->nullable()->after('exam_status');
                });
            }
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

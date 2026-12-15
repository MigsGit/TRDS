<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSuperiorToGrrExamTables extends Migration
{
    public function up()
    {
        // Superior (RapidX employee number) who is emailed before the 3rd take
        Schema::table('grr_exam_settings', function (Blueprint $table) {
            $table->string('superior_emp_no')->nullable()->after('checked_by');
        });

        // When the superior was emailed for this employee (so it is sent only once)
        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->timestamp('superior_notified_at')->nullable()->after('exam_result');
        });
    }

    public function down()
    {
        Schema::table('grr_exam_employees', function (Blueprint $table) {
            $table->dropColumn('superior_notified_at');
        });

        Schema::table('grr_exam_settings', function (Blueprint $table) {
            $table->dropColumn('superior_emp_no');
        });
    }
}

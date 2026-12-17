<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRetakeAndSuperiorToMsaExams extends Migration
{
    public function up()
    {
        Schema::table('msa_exam_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('msa_exam_settings', 'take')) {
                $table->unsignedTinyInteger('take')->default(1)->after('exam_status')->comment('Current take, 1 to 3');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'superior_emp_no')) {
                $table->text('superior_emp_no')->nullable()->comment('Concerned personnel/s (EmpNo, comma separated) emailed before the 3rd take');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'superior_notified_at')) {
                $table->timestamp('superior_notified_at')->nullable();
            }
        });

        if (!Schema::hasColumn('msa_exam_answers', 'take')) {
            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->dropUnique('msa_exam_answers_exam_q_unique');
            });

            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->unsignedTinyInteger('take')->default(1)->after('questionnaire_id');
                $table->unique(['exam_id', 'questionnaire_id', 'take'], 'msa_exam_answers_exam_q_take_unique');
            });
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

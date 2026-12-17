<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddTrialToMsaExamAnswersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('msa_exam_answers', 'trial')) {
            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->unsignedTinyInteger('trial')->default(1)->after('take')->comment('Magplate - 1 to 3, Sockets - 1');
            });
        }

        $hasOld = DB::select("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'msa_exam_answers' AND index_name = 'msa_exam_answers_emp_q_take_unique' LIMIT 1");
        if ($hasOld) {
            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->dropUnique('msa_exam_answers_emp_q_take_unique');
            });
        }

        $hasNew = DB::select("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'msa_exam_answers' AND index_name = 'msa_exam_answers_emp_q_take_trial_unique' LIMIT 1");
        if (!$hasNew) {
            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->unique(['exam_employee_id', 'questionnaire_id', 'take', 'trial'], 'msa_exam_answers_emp_q_take_trial_unique');
            });
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

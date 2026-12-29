<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MakeMsaExamMultipleEmployees extends Migration
{
    // One examination (position + series, covering its Magplate and Sockets samples) can have many employees,
    // each with their own take count, status and answers.
    public function up()
    {
        if (!Schema::hasColumn('msa_exam_settings', 'position_id')) {
            Schema::table('msa_exam_settings', function (Blueprint $table) {
                $table->unsignedBigInteger('position_id')->nullable()->after('series_id')->comment('msa_position_settings.id');
            });

            DB::statement('UPDATE msa_exam_settings e JOIN msa_sample_settings s ON s.id = e.msa_sample_id SET e.position_id = s.position_id');
        }

        DB::statement('ALTER TABLE msa_exam_settings MODIFY emp_id VARCHAR(255) NULL');

        if (!Schema::hasTable('msa_exam_employees')) {
            Schema::create('msa_exam_employees', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('exam_id')->comment('msa_exam_settings.id');
                $table->string('emp_id');
                $table->unsignedTinyInteger('exam_status')->default(0)->comment('0 - Not finished, 3 - Finished');
                $table->unsignedTinyInteger('take')->default(1)->comment('Current take, 1 to 3');
                $table->timestamp('superior_notified_at')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'emp_id'], 'msa_exam_employees_exam_emp_unique');
            });

            // Existing single-employee exams become one employee row
            DB::statement("INSERT INTO msa_exam_employees (exam_id, emp_id, exam_status, take, superior_notified_at, created_at, updated_at)
                SELECT id, emp_id, exam_status, take, superior_notified_at, NOW(), NOW() FROM msa_exam_settings WHERE emp_id IS NOT NULL AND emp_id <> ''");
        }

        if (!Schema::hasColumn('msa_exam_answers', 'exam_employee_id')) {
            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->unsignedBigInteger('exam_employee_id')->nullable()->after('exam_id')->comment('msa_exam_employees.id');
            });

            DB::statement('UPDATE msa_exam_answers a JOIN msa_exam_employees e ON e.exam_id = a.exam_id SET a.exam_employee_id = e.id');

            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->dropUnique('msa_exam_answers_exam_q_take_unique');
            });

            Schema::table('msa_exam_answers', function (Blueprint $table) {
                $table->unique(['exam_employee_id', 'questionnaire_id', 'take'], 'msa_exam_answers_emp_q_take_unique');
            });
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * For databases that ran the first version of create_msa_exam_settings_table
 * (control number + separate msa_exam_employees table). Does nothing otherwise.
 */
class MakeMsaExamSingleEmployee extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('msa_exam_settings') || !Schema::hasColumn('msa_exam_settings', 'ctrl_number')) {
            return;
        }

        Schema::table('msa_exam_settings', function (Blueprint $table) {
            $table->string('emp_id')->nullable()->after('series_id');
            $table->unsignedTinyInteger('exam_status')->default(0)->after('venue');
        });

        // Keep the first employee of each old exam; the others become their own exam
        if (Schema::hasTable('msa_exam_employees')) {
            $now = now();
            foreach (DB::table('msa_exam_settings')->get() as $exam) {
                $rows = DB::table('msa_exam_employees')->where('exam_id', $exam->id)->orderBy('id')->get();
                foreach ($rows as $i => $row) {
                    if ($i === 0) {
                        DB::table('msa_exam_settings')->where('id', $exam->id)
                            ->update(['emp_id' => $row->emp_id, 'exam_status' => $row->exam_status]);
                        continue;
                    }
                    DB::table('msa_exam_settings')->insert([
                        'series_id' => $exam->series_id, 'emp_id' => $row->emp_id, 'venue' => $exam->venue,
                        'exam_status' => $row->exam_status, 'status' => $exam->status,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
            DB::table('msa_exam_settings')->whereNull('emp_id')->delete();
            Schema::drop('msa_exam_employees');
        }

        Schema::table('msa_exam_settings', function (Blueprint $table) {
            $table->dropUnique(['ctrl_number']);
        });
        Schema::table('msa_exam_settings', function (Blueprint $table) {
            $table->dropColumn('ctrl_number');
            $table->index(['series_id', 'emp_id'], 'msa_exam_settings_series_emp_idx');
        });
    }

    public function down()
    {
    }
}

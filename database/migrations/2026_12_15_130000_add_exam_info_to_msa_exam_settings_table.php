<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExamInfoToMsaExamSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('msa_exam_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('msa_exam_settings', 'ctrl_number')) {
                $table->string('ctrl_number')->nullable()->after('id');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'section')) {
                $table->string('section')->nullable()->after('ctrl_number');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'msa_sample_id')) {
                $table->unsignedBigInteger('msa_sample_id')->nullable()->after('series_id')->comment('msa_sample_settings.id (MSA No.)');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'station')) {
                $table->string('station')->nullable()->after('emp_id');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'conducted_by')) {
                $table->string('conducted_by')->nullable()->after('venue');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'checked_by')) {
                $table->text('checked_by')->nullable()->after('conducted_by')->comment('JSON list of employee numbers');
            }
            if (!Schema::hasColumn('msa_exam_settings', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('msa_exam_settings', 'purpose')) {
                $table->text('purpose')->nullable();
            }
            if (!Schema::hasColumn('msa_exam_settings', 'instruction')) {
                $table->text('instruction')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('msa_exam_settings', function (Blueprint $table) {
            $table->dropColumn(['ctrl_number', 'section', 'msa_sample_id', 'station', 'conducted_by', 'checked_by', 'description', 'purpose', 'instruction']);
        });
    }
}

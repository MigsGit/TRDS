<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The picture is uploaded once per MSA sample (not per questionnaire item).
 * Safe on databases that did or did not run the earlier per-item version.
 */
class MoveImageToMsaSampleSettingsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('msa_sample_settings') && !Schema::hasColumn('msa_sample_settings', 'image')) {
            Schema::table('msa_sample_settings', function (Blueprint $table) {
                $table->string('image')->nullable()->after('series_id');
            });
        }

        if (Schema::hasTable('msa_questionnaire_settings') && Schema::hasColumn('msa_questionnaire_settings', 'image')) {
            Schema::table('msa_questionnaire_settings', function (Blueprint $table) {
                $table->dropColumn('image');
            });
        }
    }

    public function down()
    {
    }
}

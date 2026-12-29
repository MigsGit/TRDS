<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRemarkToMsaAccuracyLevelSettingsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('msa_accuracy_level_settings') && !Schema::hasColumn('msa_accuracy_level_settings', 'remark')) {
            Schema::table('msa_accuracy_level_settings', function (Blueprint $table) {
                $table->string('remark')->nullable()->after('tolerance_to')->comment('Very Good, Good, Disqualified');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('msa_accuracy_level_settings', 'remark')) {
            Schema::table('msa_accuracy_level_settings', function (Blueprint $table) {
                $table->dropColumn('remark');
            });
        }
    }
}

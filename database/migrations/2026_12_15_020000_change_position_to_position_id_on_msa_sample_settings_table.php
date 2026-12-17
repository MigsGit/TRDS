<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * For databases that already ran the first version of
 * create_msa_sample_settings_table (text `position` column).
 * Does nothing when `position_id` already exists.
 */
class ChangePositionToPositionIdOnMsaSampleSettingsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('msa_sample_settings')
            || Schema::hasColumn('msa_sample_settings', 'position_id')
            || !Schema::hasColumn('msa_sample_settings', 'position')) {
            return;
        }

        Schema::table('msa_sample_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('position_id')->nullable()->after('id')->comment('msa_position_settings.id');
        });

        // Carry existing text positions over to the position master list
        $now = now();
        foreach (DB::table('msa_sample_settings')->distinct()->pluck('position') as $name) {
            $id = DB::table('msa_position_settings')->where('position', $name)->value('id')
                ?: DB::table('msa_position_settings')->insertGetId([
                    'position' => $name, 'status' => 0, 'created_at' => $now, 'updated_at' => $now,
                ]);
            DB::table('msa_sample_settings')->where('position', $name)->update(['position_id' => $id]);
        }

        Schema::table('msa_sample_settings', function (Blueprint $table) {
            $table->dropUnique('msa_sample_settings_position_series_unique');
        });

        Schema::table('msa_sample_settings', function (Blueprint $table) {
            $table->dropColumn('position');
            $table->unique(['position_id', 'series_id'], 'msa_sample_settings_position_series_unique');
        });
    }

    public function down()
    {
        // Intentionally empty: reverting would lose the position master link.
    }
}

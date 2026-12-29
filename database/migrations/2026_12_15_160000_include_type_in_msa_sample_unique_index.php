<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IncludeTypeInMsaSampleUniqueIndex extends Migration
{
    private function indexExists($name)
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::raw('DATABASE()'))
            ->where('table_name', 'msa_sample_settings')
            ->where('index_name', $name)
            ->exists();
    }

    // The same position + series may exist once per type (Magplate and Sockets)
    public function up()
    {
        if ($this->indexExists('msa_sample_settings_position_series_unique')) {
            Schema::table('msa_sample_settings', function (Blueprint $table) {
                $table->dropUnique('msa_sample_settings_position_series_unique');
            });
        }

        if (!$this->indexExists('msa_sample_settings_position_series_type_unique')) {
            Schema::table('msa_sample_settings', function (Blueprint $table) {
                $table->unique(['position_id', 'series_id', 'type'], 'msa_sample_settings_position_series_type_unique');
            });
        }
    }

    public function down()
    {
        // intentionally left empty
    }
}

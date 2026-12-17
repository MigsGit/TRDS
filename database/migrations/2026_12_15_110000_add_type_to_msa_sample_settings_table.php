<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToMsaSampleSettingsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('msa_sample_settings', 'type')) {
            Schema::table('msa_sample_settings', function (Blueprint $table) {
                $table->string('type')->nullable()->after('series_id')->comment('Magplate or Sockets');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('msa_sample_settings', 'type')) {
            Schema::table('msa_sample_settings', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
}

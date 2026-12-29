<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMsaNoToMsaSampleSettingsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('msa_sample_settings', 'msa_no')) {
            Schema::table('msa_sample_settings', function (Blueprint $table) {
                $table->string('msa_no')->nullable()->after('id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('msa_sample_settings', 'msa_no')) {
            Schema::table('msa_sample_settings', function (Blueprint $table) {
                $table->dropColumn('msa_no');
            });
        }
    }
}

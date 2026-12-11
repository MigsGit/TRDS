<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStatusToRecertificationTypeSettingsTable extends Migration
{
    // Several settings can now exist per type, each with its own active/inactive status
    public function up()
    {
        Schema::table('recertification_type_settings', function (Blueprint $table) {
            $table->dropUnique(['recertification_type']);
            $table->string('status')->default(0)->after('instruction')->comment('0 - Active, 1 - Inactive');
        });
    }

    public function down()
    {
        Schema::table('recertification_type_settings', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->unique('recertification_type');
        });
    }
}

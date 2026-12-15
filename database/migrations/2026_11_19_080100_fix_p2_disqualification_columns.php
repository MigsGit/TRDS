<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixP2DisqualificationColumns extends Migration
{
    public function up()
    {
        // The controller reads/writes training_type, but the first migration created training_category.
        if (!Schema::hasColumn('p2_reorientations', 'training_type')) {
            if (Schema::hasColumn('p2_reorientations', 'training_category')) {
                DB::statement('ALTER TABLE p2_reorientations CHANGE training_category training_type TINYINT UNSIGNED NULL');
            } else {
                Schema::table('p2_reorientations', function (Blueprint $table) {
                    $table->unsignedTinyInteger('training_type')->nullable()->after('status');
                });
            }
        }

        // conducted_by stores a SystemOne EmpNo (string), so it cannot be a foreign key to users.id.
        $foreign_keys = DB::select(
            "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'p2_counseling_reorientations'
             AND COLUMN_NAME = 'conducted_by'
             AND REFERENCED_TABLE_NAME IS NOT NULL"
        );

        foreach ($foreign_keys as $foreign_key) {
            Schema::table('p2_counseling_reorientations', function (Blueprint $table) use ($foreign_key) {
                $table->dropForeign($foreign_key->name);
            });
        }
    }

    public function down()
    {
        // Not reversible on purpose: the old column name and foreign key were wrong.
    }
}

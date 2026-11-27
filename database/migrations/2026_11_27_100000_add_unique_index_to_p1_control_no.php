<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddUniqueIndexToP1ControlNo extends Migration
{
    public function up()
    {
        // Stop here (nothing is changed) when duplicate control numbers already exist, and list them
        $duplicates = DB::select(
            'SELECT control_no, COUNT(*) AS total FROM p1_personnel_disqualifications
             WHERE control_no IS NOT NULL GROUP BY control_no HAVING COUNT(*) > 1'
        );

        if (count($duplicates) > 0) {
            $list = collect($duplicates)->map(function ($row) {
                return $row->control_no . ' (' . $row->total . ' records)';
            })->implode(', ');

            throw new \Exception('Cannot add the unique index. Duplicate control numbers exist: ' . $list);
        }

        // The first 191 characters are indexed (a control number is much shorter), so it works on every MySQL version.
        DB::statement('ALTER TABLE p1_personnel_disqualifications ADD UNIQUE INDEX p1_control_no_unique (control_no(191))');
    }

    public function down()
    {
        DB::statement('ALTER TABLE p1_personnel_disqualifications DROP INDEX p1_control_no_unique');
    }
}

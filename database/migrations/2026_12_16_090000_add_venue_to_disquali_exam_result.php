<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVenueToDisqualiExamResult extends Migration
{
    public function up()
    {
        Schema::table('disqualification_exam_results', function (Blueprint $table) {
            // id from dropdown_master_details (master "Venue"); nullable so old rows stay valid
            $table->unsignedBigInteger('training_venue')->nullable()->after('date_hired');
            $table->foreign('training_venue', 'disquali_exam_results_training_venue_foreign')
                ->references('id')->on('dropdown_master_details');
        });
    }

    public function down()
    {
        Schema::table('disqualification_exam_results', function (Blueprint $table) {
            $table->dropForeign('disquali_exam_results_training_venue_foreign');
            $table->dropColumn('training_venue');
        });
    }
}

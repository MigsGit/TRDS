<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateP6InspectionRowsTable extends Migration
{
    public function up()
    {
        // Operator and QC Inspector only: 5 lots. Rows are replaced on every save.
        Schema::create('p6_inspection_rows', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('p1_id')->index()->comment('p1_personnel_disqualifications.id');
            $table->unsignedTinyInteger('row_no');
            $table->string('part_name')->nullable();
            $table->string('lot_no')->nullable();
            $table->unsignedInteger('lot_qty_ipqc')->nullable();
            $table->unsignedInteger('sample_iqc_oqc')->nullable();
            $table->unsignedInteger('accept')->nullable();
            $table->unsignedInteger('reject')->nullable();
            $table->string('mode_of_defect')->nullable();
            $table->string('qc_inspector')->nullable()->comment('SystemOne EmpNo');
            $table->date('qc_date')->nullable();
            $table->timestamps();

            $table->foreign('p1_id')->references('id')->on('p1_personnel_disqualifications')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('p6_inspection_rows');
    }
}

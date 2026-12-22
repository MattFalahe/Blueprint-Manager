<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The copy jobs making what a request ordered.
 */
class CreateBlueprintOrderJobsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_order_jobs')) {
            return;
        }

        Schema::create('blueprint_order_jobs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('line_id')->index();
            $table->unsignedBigInteger('job_id')->unique();
            // The SeAT account that linked it by hand, null when matched.
            $table->unsignedBigInteger('linked_by')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_order_jobs');
    }
}

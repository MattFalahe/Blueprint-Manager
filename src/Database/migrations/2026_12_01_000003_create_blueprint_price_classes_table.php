<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prices for one kind of blueprint, in ISK per copy and per run.
 */
class CreateBlueprintPriceClassesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_price_classes')) {
            return;
        }

        Schema::create('blueprint_price_classes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id')->index();
            $table->string('name', 100);
            $table->decimal('per_copy', 20, 2)->default(0);
            $table->decimal('per_run', 20, 2)->default(0);
            // Most runs an ordered copy may have. SeAT's static data does not
            // carry EVE's own limit.
            $table->unsignedInteger('max_runs')->nullable();
            // Catches every type no other class covers.
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_price_classes');
    }
}

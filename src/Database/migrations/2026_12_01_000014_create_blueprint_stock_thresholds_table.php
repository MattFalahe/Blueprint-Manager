<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The fewest free copies a programme wants, for a price class or one blueprint.
 * A blueprint's own number wins.
 */
class CreateBlueprintStockThresholdsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_stock_thresholds')) {
            return;
        }

        Schema::create('blueprint_stock_thresholds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id');
            $table->unsignedBigInteger('class_id')->nullable();
            $table->unsignedInteger('type_id')->nullable();
            $table->unsignedInteger('minimum');
            $table->timestamps();

            $table->unique(['programme_id', 'class_id'], 'blueprint_stock_thresholds_class');
            $table->unique(['programme_id', 'type_id'], 'blueprint_stock_thresholds_type');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_stock_thresholds');
    }
}

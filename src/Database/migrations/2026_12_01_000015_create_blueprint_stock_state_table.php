<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How each watched blueprint's stock stood at the last check, so a drop is
 * announced once.
 */
class CreateBlueprintStockStateTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_stock_state')) {
            return;
        }

        Schema::create('blueprint_stock_state', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id');
            $table->unsignedInteger('type_id');
            $table->string('status', 8); // ok | low | out
            $table->timestamp('changed_at')->nullable();
            $table->timestamps();

            $table->unique(['programme_id', 'type_id'], 'blueprint_stock_state_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_stock_state');
    }
}

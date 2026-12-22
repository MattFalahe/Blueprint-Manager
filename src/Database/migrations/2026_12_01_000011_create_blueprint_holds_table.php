<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Copies set aside for a basket or a sent request. One row per copy, and the
 * unique item is what stops two people taking the same one.
 */
class CreateBlueprintHoldsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_holds')) {
            return;
        }

        Schema::create('blueprint_holds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id')->unique();
            $table->unsignedBigInteger('corporation_id')->index();
            $table->unsignedInteger('type_id');
            $table->unsignedBigInteger('order_id')->index();
            // A blueprint_basket_lines id for a basket, a blueprint_requests id
            // for a request.
            $table->unsignedBigInteger('line_id');
            $table->unsignedBigInteger('user_id');
            $table->string('kind', 8); // basket | request
            // Null for a request: those are kept until it is over.
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['kind', 'line_id'], 'blueprint_holds_line');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_holds');
    }
}

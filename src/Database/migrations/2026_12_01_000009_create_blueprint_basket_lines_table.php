<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What is in a basket. Kept apart from blueprint_requests so a basket nobody
 * sent never counts as a pending request.
 */
class CreateBlueprintBasketLinesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_basket_lines')) {
            return;
        }

        Schema::create('blueprint_basket_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedInteger('type_id');
            $table->string('source', 8); // stock | order
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('runs');
            $table->unsignedTinyInteger('me');
            $table->unsignedTinyInteger('te');
            $table->timestamps();

            $table->unique(['order_id', 'type_id', 'source', 'runs', 'me', 'te'], 'blueprint_basket_lines_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_basket_lines');
    }
}

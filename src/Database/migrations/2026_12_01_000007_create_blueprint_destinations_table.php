<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a programme hauls copies to, and what it charges per request.
 */
class CreateBlueprintDestinationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_destinations')) {
            return;
        }

        Schema::create('blueprint_destinations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id')->index();
            $table->string('name');
            $table->decimal('fee', 20, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_destinations');
    }
}

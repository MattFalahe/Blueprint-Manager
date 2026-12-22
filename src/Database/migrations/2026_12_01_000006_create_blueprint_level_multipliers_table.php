<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Percent of the full price at each ME and TE level. A level without a row sits
 * on the straight line from the programme's cheapest percentage up to 100.
 */
class CreateBlueprintLevelMultipliersTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_level_multipliers')) {
            return;
        }

        Schema::create('blueprint_level_multipliers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id');
            $table->string('kind', 2); // me | te
            $table->unsignedTinyInteger('level');
            $table->decimal('percent', 6, 2);
            $table->timestamps();

            $table->unique(['programme_id', 'kind', 'level'], 'blueprint_level_multipliers_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_level_multipliers');
    }
}

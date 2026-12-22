<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One blueprint's own prices, used instead of its class.
 */
class CreateBlueprintPriceOverridesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_price_overrides')) {
            return;
        }

        Schema::create('blueprint_price_overrides', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id');
            $table->unsignedInteger('type_id');
            $table->decimal('per_copy', 20, 2)->default(0);
            $table->decimal('per_run', 20, 2)->default(0);
            $table->unsignedInteger('max_runs')->nullable();
            $table->timestamps();

            $table->unique(['programme_id', 'type_id'], 'blueprint_price_overrides_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_price_overrides');
    }
}

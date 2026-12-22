<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The branches of the blueprint tree a price class covers. A branch belongs to
 * one class per programme, and the branch closest to the type wins.
 */
class CreateBlueprintPriceClassGroupsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_price_class_groups')) {
            return;
        }

        Schema::create('blueprint_price_class_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id');
            $table->unsignedBigInteger('class_id')->index();
            $table->unsignedInteger('market_group_id');
            $table->timestamps();

            $table->unique(['programme_id', 'market_group_id'], 'blueprint_price_class_groups_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_price_class_groups');
    }
}

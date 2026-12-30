<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A guest of the public shop can order for a corporation, which then gets the
 * contract instead of a character.
 */
class AddGuestCorporationToBlueprintOrders extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_orders') && !Schema::hasColumn('blueprint_orders', 'guest_corporation_id')) {
            Schema::table('blueprint_orders', function (Blueprint $table) {
                $table->unsignedBigInteger('guest_corporation_id')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('blueprint_orders', 'guest_corporation_id')) {
            Schema::table('blueprint_orders', fn (Blueprint $table) => $table->dropColumn('guest_corporation_id'));
        }
    }
}

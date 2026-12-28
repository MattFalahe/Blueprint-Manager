<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where copies are picked up or delivered, as a station, structure or system
 * SeAT knows, so a contract made somewhere else can be noticed.
 *
 * Places added before this stay what they were: a delivery to a name. A sent
 * request keeps its own copy of the place, like it does of the fee.
 */
class AddLocationsToBlueprintManager extends Migration
{
    private const COLUMNS = [
        'blueprint_destinations' => ['kind', 'location_type', 'location_id'],
        'blueprint_orders' => ['destination_kind', 'destination_location_type', 'destination_location_id'],
    ];

    public function up()
    {
        foreach (self::COLUMNS as $name => [$kind, $type, $id]) {
            if (!Schema::hasTable($name)) {
                continue;
            }

            Schema::table($name, function (Blueprint $table) use ($name, $kind, $type, $id) {
                if (!Schema::hasColumn($name, $kind)) {
                    // pickup | delivery
                    $table->string($kind, 16)->default('delivery');
                }
                if (!Schema::hasColumn($name, $type)) {
                    // station | structure | system
                    $table->string($type, 16)->nullable();
                }
                if (!Schema::hasColumn($name, $id)) {
                    $table->unsignedBigInteger($id)->nullable();
                }
            });
        }
    }

    public function down()
    {
        foreach (self::COLUMNS as $name => $columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($name, $column)) {
                    Schema::table($name, fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets one request hold several blueprints. Each stays a row here, so the
 * statistics and other plugins keep counting what they counted before. Rows
 * from before 3.0 keep these empty.
 */
class AddOrderColumnsToBlueprintRequestsTable extends Migration
{
    public function up()
    {
        $columns = [
            'order_id' => fn (Blueprint $table) => $table->unsignedBigInteger('order_id')->nullable()->index('blueprint_requests_order_id'),
            'source' => fn (Blueprint $table) => $table->string('source', 8)->nullable(), // stock | order
            'me' => fn (Blueprint $table) => $table->unsignedTinyInteger('me')->nullable(),
            'te' => fn (Blueprint $table) => $table->unsignedTinyInteger('te')->nullable(),
            'price' => fn (Blueprint $table) => $table->decimal('price', 20, 2)->nullable(),
        ];

        foreach ($columns as $name => $add) {
            if (!Schema::hasColumn('blueprint_requests', $name)) {
                Schema::table('blueprint_requests', $add);
            }
        }
    }

    public function down()
    {
        foreach (['order_id', 'source', 'me', 'te', 'price'] as $name) {
            if (Schema::hasColumn('blueprint_requests', $name)) {
                Schema::table('blueprint_requests', fn (Blueprint $table) => $table->dropColumn($name));
            }
        }
    }
}

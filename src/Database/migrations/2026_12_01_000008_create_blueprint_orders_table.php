<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A member's basket, and the request it turns into once sent. Its lines are
 * blueprint_basket_lines until then and blueprint_requests from then on.
 */
class CreateBlueprintOrdersTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_orders')) {
            return;
        }

        Schema::create('blueprint_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('programme_id')->nullable()->index();
            $table->unsignedBigInteger('corporation_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('character_id')->nullable();

            // Pasted into the contract's description, so the two can be matched.
            $table->string('order_key', 16)->nullable()->unique();
            // basket | sent | approved | copying | ready | contract_sent |
            // delivered | rejected | cancelled
            $table->string('stage', 16)->default('basket');
            // user:corporation while it is a basket, null once sent, so nobody
            // ends up with two baskets for one library.
            $table->string('basket_key', 48)->nullable()->unique();

            // Copied in when sent. Later price or destination changes leave a
            // sent request alone.
            $table->unsignedBigInteger('destination_id')->nullable();
            $table->string('destination_name')->nullable();
            $table->decimal('hauling_fee', 20, 2)->default(0);
            // Null is "price on request".
            $table->decimal('total', 20, 2)->nullable();

            $table->text('notes')->nullable();
            $table->text('response_notes')->nullable();
            $table->unsignedBigInteger('contract_id')->nullable()->index();
            $table->json('flags_json')->nullable();
            // What a cancelled request asked for. Its lines are removed, as a
            // withdrawn request never counted in the statistics.
            $table->json('cancelled_lines')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['corporation_id', 'stage'], 'blueprint_orders_corporation_stage');
            $table->index(['user_id', 'stage'], 'blueprint_orders_user_stage');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_orders');
    }
}

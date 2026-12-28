<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a programme charges for its copies, and telling a requester on
 * Discord how their request is going.
 *
 * Everything starts off: copies are free until a programme says otherwise, and
 * nobody is mentioned or messaged until an event is ticked.
 *
 * blueprint_direct_messages has one row per request and event, so a request
 * that passes the same step twice never messages anyone twice.
 */
class AddChargesAndRequesterPingsToBlueprintManager extends Migration
{
    public function up()
    {
        if (Schema::hasTable('blueprint_programmes')) {
            Schema::table('blueprint_programmes', function (Blueprint $table) {
                if (!Schema::hasColumn('blueprint_programmes', 'charges')) {
                    $table->boolean('charges')->default(false)->after('enabled');
                }
                if (!Schema::hasColumn('blueprint_programmes', 'dm_events')) {
                    $table->json('dm_events')->nullable()->after('baseline_groups');
                }
            });
        }

        if (Schema::hasTable('blueprint_webhook_configs') && !Schema::hasColumn('blueprint_webhook_configs', 'requester_events')) {
            Schema::table('blueprint_webhook_configs', function (Blueprint $table) {
                $table->json('requester_events')->nullable();
            });
        }

        if (!Schema::hasTable('blueprint_direct_messages')) {
            Schema::create('blueprint_direct_messages', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('order_id');
                $table->string('event', 40);
                $table->unsignedInteger('user_id');
                $table->string('status', 16)->default('pending');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('error', 255)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->unique(['order_id', 'event'], 'blueprint_dm_order_event_unique');
                $table->index('created_at', 'blueprint_dm_created_at_index');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('blueprint_direct_messages');

        if (Schema::hasColumn('blueprint_webhook_configs', 'requester_events')) {
            Schema::table('blueprint_webhook_configs', fn (Blueprint $table) => $table->dropColumn('requester_events'));
        }

        foreach (['dm_events', 'charges'] as $column) {
            if (Schema::hasColumn('blueprint_programmes', $column)) {
                Schema::table('blueprint_programmes', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
}

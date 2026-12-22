<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Four more notifications, each with its own switch and role. They start off,
 * so a webhook that already exists posts nothing new until someone asks for it.
 */
class AddDeliveryAndStockToBlueprintWebhookConfigs extends Migration
{
    private const ACTIONS = ['ready', 'contract_flagged', 'stock_low', 'stock_summary'];

    public function up()
    {
        foreach (self::ACTIONS as $action) {
            if (!Schema::hasColumn('blueprint_webhook_configs', 'notify_' . $action)) {
                Schema::table('blueprint_webhook_configs', fn (Blueprint $table) => $table->boolean('notify_' . $action)->default(false));
            }
            if (!Schema::hasColumn('blueprint_webhook_configs', 'ping_role_' . $action)) {
                Schema::table('blueprint_webhook_configs', fn (Blueprint $table) => $table->string('ping_role_' . $action, 50)->nullable());
            }
        }
    }

    public function down()
    {
        foreach (self::ACTIONS as $action) {
            foreach (['notify_', 'ping_role_'] as $prefix) {
                if (Schema::hasColumn('blueprint_webhook_configs', $prefix . $action)) {
                    Schema::table('blueprint_webhook_configs', fn (Blueprint $table) => $table->dropColumn($prefix . $action));
                }
            }
        }
    }
}

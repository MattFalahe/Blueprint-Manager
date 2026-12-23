<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Plugin Health report, off until someone ticks it. What a webhook was last
 * told is kept with it, so clearing the cache never sends the same list again
 * and a webhook ticked later still gets it.
 */
class AddPluginHealthToBlueprintWebhookConfigs extends Migration
{
    public function up()
    {
        $columns = [
            'notify_plugin_health' => fn (Blueprint $table) => $table->boolean('notify_plugin_health')->default(false),
            'ping_role_plugin_health' => fn (Blueprint $table) => $table->string('ping_role_plugin_health', 50)->nullable(),
            'health_fingerprint' => fn (Blueprint $table) => $table->string('health_fingerprint', 32)->nullable(),
            'health_sent_at' => fn (Blueprint $table) => $table->timestamp('health_sent_at')->nullable(),
        ];

        foreach ($columns as $name => $add) {
            if (!Schema::hasColumn('blueprint_webhook_configs', $name)) {
                Schema::table('blueprint_webhook_configs', $add);
            }
        }
    }

    public function down()
    {
        foreach (['notify_plugin_health', 'ping_role_plugin_health', 'health_fingerprint', 'health_sent_at'] as $name) {
            if (Schema::hasColumn('blueprint_webhook_configs', $name)) {
                Schema::table('blueprint_webhook_configs', fn (Blueprint $table) => $table->dropColumn($name));
            }
        }
    }
}

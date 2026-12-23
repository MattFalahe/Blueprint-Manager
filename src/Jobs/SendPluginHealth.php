<?php

namespace BlueprintManager\Jobs;

use BlueprintManager\Models\WebhookConfig;
use BlueprintManager\Services\DiscordNotificationService;
use BlueprintManager\Services\PluginHealth;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Tells the webhooks that take Plugin Health what will not work.
 */
class SendPluginHealth implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 240;

    // The next day's run picks up a missed report. A second try could post one twice.
    public int $tries = 1;

    public int $backoff = 60;

    public function __construct(private bool $force = false)
    {
    }

    public function handle(PluginHealth $health, DiscordNotificationService $discord): void
    {
        // Asked first, so an install where nobody ticked it checks nothing.
        $webhooks = WebhookConfig::where('enabled', true)->where('notify_plugin_health', true)->get();

        if ($webhooks->isEmpty()) {
            return;
        }

        $all = $health->findings();

        foreach ($webhooks as $webhook) {
            $findings = $health->forWebhook($webhook, $all);

            if (!$this->force && !$health->isDue($webhook, $findings)) {
                continue;
            }

            // A webhook that did not take it is tried again tomorrow.
            if ($discord->notifyHealth($webhook, $findings)) {
                $webhook->forceFill(['health_fingerprint' => PluginHealth::fingerprint($findings), 'health_sent_at' => now()])->save();
            }
        }
    }
}

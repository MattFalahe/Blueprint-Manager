<?php

namespace BlueprintManager\Jobs;

use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Programme;
use BlueprintManager\Services\ContractTracker;
use BlueprintManager\Services\CopyJobTracker;
use BlueprintManager\Services\DiscordNotificationService;
use BlueprintManager\Services\HoldService;
use BlueprintManager\Services\StockService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Reads what SeAT learnt since the last run: copy jobs, contracts and stock.
 */
class SyncRequests implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const LAST_RUN = 'blueprint-manager:last-sync';

    public int $timeout = 300;

    public int $tries = 2;

    public int $backoff = 60;

    public function handle(CopyJobTracker $jobs, ContractTracker $contracts, StockService $stock, DiscordNotificationService $discord, HoldService $holds): void
    {
        $lock = Cache::lock('blueprint-manager:sync', 600);

        if (!$lock->get()) {
            return;
        }

        try {
            foreach (Programme::all() as $programme) {
                $this->guarded($programme, 'copy jobs', fn () => $jobs->track($programme));
                $this->guarded($programme, 'contracts', fn () => $contracts->track($programme));
                $this->guarded($programme, 'stock', function () use ($programme, $stock, $discord) {
                    $dropped = $programme->enabled ? $stock->check($programme) : [];

                    if ($dropped !== []) {
                        $discord->notifyStock($programme, 'stock_low', $dropped);
                    }
                });
            }

            // They stopped counting when their time ran out.
            Hold::expired()->where('expires_at', '<', now()->subDay())->delete();
            $holds->forgetHandedOver();
            Cache::forever(self::LAST_RUN, now()->getTimestamp());
        } finally {
            $lock->release();
        }
    }

    /** One programme's trouble must not stop the others. */
    private function guarded(Programme $programme, string $what, callable $work): void
    {
        try {
            $work();
        } catch (\Throwable $e) {
            Log::error('[Blueprint Manager] Could not read the ' . $what . ' of corporation ' . $programme->corporation_id . ': ' . $e->getMessage(), ['exception' => $e]);
        }
    }
}

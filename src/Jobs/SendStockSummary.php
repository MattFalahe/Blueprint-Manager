<?php

namespace BlueprintManager\Jobs;

use BlueprintManager\Models\Programme;
use BlueprintManager\Services\DiscordNotificationService;
use BlueprintManager\Services\StockService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Lists what is still below its minimum, once a day.
 */
class SendStockSummary implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 120;

    // A second try could post the same list twice.
    public int $tries = 1;

    public int $backoff = 60;

    public function handle(StockService $stock, DiscordNotificationService $discord): void
    {
        foreach (Programme::where('enabled', true)->get() as $programme) {
            $short = $stock->short($programme);

            if ($short !== []) {
                $discord->notifyStock($programme, 'stock_summary', $short);
            }
        }
    }
}

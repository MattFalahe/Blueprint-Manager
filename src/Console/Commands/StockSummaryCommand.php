<?php

namespace BlueprintManager\Console\Commands;

use BlueprintManager\Jobs\SendStockSummary;
use Illuminate\Console\Command;

class StockSummaryCommand extends Command
{
    protected $signature = 'blueprint-manager:stock-summary {--now : Run here instead of on the queue}';

    protected $description = 'Post the blueprints that are below their minimum stock';

    public function handle(): int
    {
        $this->option('now') ? SendStockSummary::dispatchSync() : SendStockSummary::dispatch();
        $this->info($this->option('now') ? 'Done.' : 'Queued.');

        return self::SUCCESS;
    }
}

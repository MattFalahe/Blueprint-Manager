<?php

namespace BlueprintManager\Console\Commands;

use BlueprintManager\Jobs\SyncRequests;
use Illuminate\Console\Command;

class SyncCommand extends Command
{
    protected $signature = 'blueprint-manager:sync {--now : Run here instead of on the queue}';

    protected $description = 'Follow blueprint requests through copy jobs and contracts, and check the stock';

    public function handle(): int
    {
        $this->option('now') ? SyncRequests::dispatchSync() : SyncRequests::dispatch();
        $this->info($this->option('now') ? 'Done.' : 'Queued.');

        return self::SUCCESS;
    }
}

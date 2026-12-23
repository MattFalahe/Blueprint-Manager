<?php

namespace BlueprintManager\Console\Commands;

use BlueprintManager\Jobs\SendPluginHealth;
use BlueprintManager\Services\PluginHealth;
use Illuminate\Console\Command;

class PluginHealthCommand extends Command
{
    protected $signature = 'blueprint-manager:plugin-health
                            {--show : List what was found here and send nothing}
                            {--force : Send it even when nothing changed}';

    protected $description = 'Tell the webhooks that take Plugin Health what looks set up but will not work';

    public function handle(PluginHealth $health): int
    {
        if (!$this->option('show')) {
            SendPluginHealth::dispatch((bool) $this->option('force'));
            $this->info('Queued.');

            return self::SUCCESS;
        }

        $findings = $health->findings();

        foreach ($findings as $finding) {
            $this->line($finding['title']);
            $this->line('    ' . $finding['detail']);
            $this->line('    Where: ' . $finding['action']);
        }

        if ($findings === []) {
            $this->info('Nothing to look at.');
        }

        return self::SUCCESS;
    }
}

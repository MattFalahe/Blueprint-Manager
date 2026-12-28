<?php

namespace BlueprintManager\Jobs;

use BlueprintManager\Services\RequesterMessages;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Sends one private message to a requester. Queued, so neither a manager's
 * click nor the sync waits on Discord.
 */
class SendRequesterMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * SeAT Connector sleeps out Discord's rate limit, which can be more than
     * ten seconds for each of the two calls.
     */
    public int $timeout = 90;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [60, 300];

    /**
     * @param  array  $embed  written when the step happened, since the request moves on
     */
    public function __construct(public int $messageId, public array $embed)
    {
    }

    public function handle(RequesterMessages $messages): void
    {
        $messages->send($this->messageId, $this->embed, $this->attempts() >= $this->tries);
    }
}

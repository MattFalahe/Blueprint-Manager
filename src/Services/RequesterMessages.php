<?php

namespace BlueprintManager\Services;

use BlueprintManager\Jobs\SendRequesterMessage;
use BlueprintManager\Models\DirectMessage;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Tells a requester in private how their request is going, through SeAT
 * Connector's Discord bot. A webhook can only post in its channel.
 *
 * The bot's token is never read here: SeAT Connector's own client makes the
 * calls. A member without a linked Discord account is passed over without a
 * row or a log line, as that is normal.
 */
class RequesterMessages
{
    /** Discord's codes for a message it will never deliver, however often it is tried. */
    private const REFUSALS = [
        50007 => 'They take no private messages from this server, or share no server with the bot.',
        10013 => 'Discord no longer knows this account.',
    ];

    public function __construct(private DiscordMembers $members, private DiscordNotificationService $discord)
    {
    }

    /**
     * Queue the message for a step, once.
     *
     * @param  string  $event  one of Programme::DM_EVENTS
     * @param  int|null  $about  the line or contract, for a step a request can go through more than once
     */
    public function tell(string $event, Order $order, Collection $lines, ?string $notes = null, ?int $about = null): void
    {
        try {
            $programme = Programme::ofCorporation((int) $order->corporation_id);

            if (!in_array($event, $programme->dm_events ?? [], true) || $this->members->idOf((int) $order->user_id) === null) {
                return;
            }

            $key = $event . ($about === null ? '' : ':' . $about);
            $message = DirectMessage::firstOrCreate(['order_id' => $order->id, 'event' => $key], ['user_id' => $order->user_id]);

            if ($message->wasRecentlyCreated) {
                SendRequesterMessage::dispatch((int) $message->id, $this->embed($event, $order, $lines, $notes));
            }
        } catch (\Throwable $e) {
            // The request has moved on already, and that must not be undone or
            // reported as failed because of a message.
            Log::warning('[Blueprint Manager] Could not queue a private message for request ' . $order->order_key . ': ' . $e->getMessage());
        }
    }

    /**
     * Throws only for what is worth another try, and never on the last one, so
     * a member Discord won't reach leaves a reason on the row instead of a
     * failed job.
     */
    public function send(int $messageId, array $embed, bool $lastTry): void
    {
        $message = DirectMessage::find($messageId);

        if (!$message || !in_array($message->status, [DirectMessage::PENDING, DirectMessage::FAILED], true)) {
            return;
        }

        $discordId = $this->stillWanted($message) ? $this->members->idOf($message->user_id) : null;

        if ($discordId === null) {
            $message->update(['status' => DirectMessage::SKIPPED, 'error' => 'Switched off, or the member\'s Discord link went, before it was sent.']);

            return;
        }

        $attempts = $message->attempts + 1;

        try {
            $client = (DiscordMembers::$clientClass)::getInstance();
            $channel = $client->sendCall('POST', 'users/@me/channels', ['recipient_id' => $discordId]);
            $channelId = (string) (is_array($channel) ? ($channel['id'] ?? '') : '');

            if (preg_match('/^\d{15,25}$/', $channelId) !== 1) {
                throw new \RuntimeException('Discord opened no private channel.');
            }

            $client->sendCall('POST', 'channels/{channel.id}/messages', [
                'channel.id' => $channelId,
                'embeds' => [$embed],
                // A manager's note could hold a mention.
                'allowed_mentions' => ['parse' => []],
            ]);
        } catch (\Throwable $e) {
            [$status, $code, $reason] = $this->whatDiscordSaid($e);

            if (isset(self::REFUSALS[$code]) || in_array($status, [403, 404], true)) {
                $message->update(['status' => DirectMessage::REFUSED, 'attempts' => $attempts, 'error' => Str::limit(self::REFUSALS[$code] ?? $reason, 250)]);

                return;
            }

            $message->update(['status' => DirectMessage::FAILED, 'attempts' => $attempts, 'error' => Str::limit($reason, 250)]);

            // A bad token or a malformed message fails the same way every time.
            if ($lastTry || in_array($status, [400, 401], true)) {
                Log::warning('[Blueprint Manager] Could not send a private message for request #' . $message->order_id . ': ' . $reason);

                return;
            }

            throw $e;
        }

        $message->update(['status' => DirectMessage::SENT, 'attempts' => $attempts, 'error' => null, 'sent_at' => now()]);
    }

    private function stillWanted(DirectMessage $message): bool
    {
        $order = Order::find($message->order_id);
        $programme = $order ? Programme::ofCorporation((int) $order->corporation_id) : null;

        return in_array(Str::before($message->event, ':'), $programme->dm_events ?? [], true);
    }

    private function embed(string $event, Order $order, Collection $lines, ?string $notes): array
    {
        $flags = $order->flags_json ?? [];
        $fields = [
            $this->discord->blueprintsField($lines),
            $this->discord->field('Corporation', $order->corporation->name ?? 'Unknown', true),
        ];

        // A part that was turned down has no price of its own.
        if ($event !== 'rejected') {
            $fields[] = $this->discord->priceField($order);
        }
        if ($event === 'contract_sent' && isset($flags['price_above'])) {
            $fields[] = $this->discord->field('The contract asks', number_format($flags['price_above']['asked']) . ' ISK', true);
        }
        if ($order->destination_name && $event !== 'rejected') {
            $fields[] = $this->discord->field('Deliver to', $order->destination_name, true);
        }
        if ($notes) {
            $fields[] = $this->discord->field('Response', $notes);
        }

        return [
            'title' => $this->title($event, $order),
            'description' => $this->whatNext($event, $order, $flags),
            'color' => $this->discord->getColor($event),
            'timestamp' => now()->toIso8601String(),
            'url' => route('blueprint-manager.requests'),
            'fields' => $fields,
            'footer' => ['text' => $this->signature($order)],
        ];
    }

    private function title(string $event, Order $order): string
    {
        return [
            'approved' => 'Your blueprint request was approved',
            'rejected' => $order->stage === Order::REJECTED ? 'Your blueprint request was rejected' : 'Part of your blueprint request was rejected',
            'ready' => 'Your blueprint copies are ready',
            'contract_sent' => 'Your blueprints are in a contract',
            'fulfilled' => 'Your blueprint request is delivered',
        ][$event];
    }

    private function whatNext(string $event, Order $order, array $flags): string
    {
        switch ($event) {
            case 'approved':
                return $order->stage === Order::READY
                    ? 'The copies are set aside for you and will be contracted to you in game. Nothing for you to do yet.'
                    : 'Some of the copies have to be made first. They will be contracted to you in game once they are done.';
            case 'rejected':
                return $order->stage === Order::REJECTED ? 'Nothing more will happen with it.' : 'The rest of your request carries on.';
            case 'ready':
                return 'They will be contracted to you in game. Nothing for you to do yet.';
            case 'fulfilled':
                return 'It is finished. If something is missing, ask whoever handles requests in your corporation.';
        }

        // A contract to somebody else is not theirs to accept.
        if (isset($flags['wrong_recipient'])) {
            return 'It was made out to ' . ($flags['wrong_recipient']['name'] ?? 'another character') . ', which is not one of your characters in SeAT. If that is not you, tell whoever handles requests.';
        }

        return 'Accept it in game. Its description says ' . $order->order_key . '.'
            . (isset($flags['price_above']) ? ' It asks more than your request said, so check the price first.' : '');
    }

    /** Names the plugin, this SeAT and the bot, so they know who wrote to them. */
    private function signature(Order $order): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return 'Request ' . $order->order_key . '. Blueprint Manager on ' . ($host ?: 'this SeAT') . ', sent by SeAT Connector\'s Discord bot.';
    }

    /**
     * The status, Discord's own code and its words. Never the request, which
     * names the bot's endpoint.
     *
     * @return array{0: ?int, 1: ?int, 2: string}
     */
    private function whatDiscordSaid(\Throwable $e): array
    {
        for ($cause = $e; $cause !== null; $cause = $cause->getPrevious()) {
            $response = method_exists($cause, 'getResponse') ? $cause->getResponse() : null;

            if ($response === null) {
                continue;
            }

            $status = (int) $response->getStatusCode();
            $body = json_decode((string) $response->getBody(), true);
            $body = is_array($body) ? $body : [];

            return [$status, isset($body['code']) ? (int) $body['code'] : null, 'Discord answered ' . $status . (isset($body['message']) ? ': ' . $body['message'] : '')];
        }

        return [null, null, Str::limit($e->getMessage(), 200)];
    }
}

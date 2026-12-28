<?php

namespace BlueprintManager\Services;

use BlueprintManager\Jobs\SyncRequests;
use BlueprintManager\Models\BlueprintContainerConfig;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use BlueprintManager\Models\WebhookConfig;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * What looks set up here but will not work, for the webhooks that take Plugin
 * Health reports.
 *
 * Not the Diagnostics page: a check belongs here only if an operator would want
 * to be told without being asked. Setups that can be a choice stay there.
 *
 * A list goes out when it changes, and weekly while anything is outstanding.
 * There is no mute and no acknowledge.
 */
class PluginHealth
{
    /** Days before an unchanged list is sent again. */
    public const NUDGE_DAYS = 7;

    public const CLEAR = 'clear';

    /** How long asking Discord about every webhook may take. */
    private const PROBE_SECONDS = 60;

    private const NAMED = 6;

    /** Switches that only a programme can set off. */
    private const NEEDS_PROGRAMME = ['ready', 'contract_flagged', 'stock_low', 'stock_summary'];

    public function __construct(private DiscordMembers $members)
    {
    }

    /**
     * Each finding is ['key', 'corporation_id', 'title', 'detail', 'action'].
     * The key holds ids and never the wording, since the fingerprint is built
     * from it. Without a corporation it concerns the whole install.
     *
     * @param  bool  $probe  Ask Discord whether the webhooks still exist. Never in a page.
     */
    public function findings(bool $probe = true): array
    {
        $findings = [];

        foreach ([
            'sync' => fn () => $this->sync(),
            'issuers' => fn () => $this->issuers(),
            'containers' => fn () => $this->containers(),
            'shops' => fn () => $this->shops(),
            'idle webhooks' => fn () => $this->idleWebhooks(),
            'requester pings' => fn () => $this->requesterPings(),
            'deleted webhooks' => fn () => $probe ? $this->goneWebhooks() : [],
        ] as $what => $check) {
            try {
                array_push($findings, ...$check());
            } catch (\Throwable $e) {
                // One unreadable table must not hide what the others found.
                Log::warning('[Blueprint Manager] Plugin health could not check ' . $what . ': ' . get_class($e));
            }
        }

        return $findings;
    }

    /**
     * A webhook of one corporation is not told about the others.
     */
    public function forWebhook(WebhookConfig $webhook, array $findings): array
    {
        return array_values(array_filter($findings, fn ($finding) => $webhook->corporation_id === null
            || $finding['corporation_id'] === null
            || $finding['corporation_id'] === (int) $webhook->corporation_id));
    }

    public function isDue(WebhookConfig $webhook, array $findings): bool
    {
        $now = self::fingerprint($findings);

        if ($webhook->health_fingerprint === null) {
            // Nobody asked for an all-clear before anything was wrong.
            return $now !== self::CLEAR;
        }

        if ($webhook->health_fingerprint !== $now) {
            return true;
        }

        return $now !== self::CLEAR
            && ($webhook->health_sent_at === null || $webhook->health_sent_at->lte(now()->subDays(self::NUDGE_DAYS)));
    }

    public static function fingerprint(array $findings): string
    {
        $keys = array_column($findings, 'key');
        sort($keys);

        return $keys === [] ? self::CLEAR : md5(implode('|', $keys));
    }

    private function sync(): array
    {
        $last = Cache::get(SyncRequests::LAST_RUN);

        // Nothing on record can just mean the cache was cleared.
        if ($last === null || $last >= now()->subHours(2)->getTimestamp() || !Programme::exists()) {
            return [];
        }

        return [$this->finding('sync_stopped', null, 'Requests are no longer being followed', 'Copy jobs, contracts and stock were last checked on ' . gmdate('j M Y, H:i', $last) . ' EVE time. It should happen every 15 minutes.', 'SeAT\'s queue and scheduler. SeAT admins see more under Diagnostics > Programmes')];
    }

    /** Programmes whose contracts SeAT cannot see, so nothing is ever marked delivered. */
    private function issuers(): array
    {
        $findings = [];

        foreach (Programme::with('corporation')->where('enabled', true)->get() as $programme) {
            $corporationId = (int) $programme->corporation_id;
            $name = $programme->corporation->name ?? '#' . $corporationId;

            if ($programme->contract_issuer === Programme::ISSUER_CHARACTER) {
                $issuer = (int) $programme->issuer_character_id;

                if (!DB::table('refresh_tokens')->where('character_id', $issuer)->whereNull('deleted_at')->exists()) {
                    $who = DB::table('character_infos')->where('character_id', $issuer)->value('name') ?? '#' . $issuer;
                    $findings[] = $this->finding('issuer_token:' . $programme->id . ':' . $issuer, $corporationId, 'Contracts of ' . $name . ' can\'t be seen', $who . ' makes the contracts, but has no valid token in SeAT. No contract is found or checked until they sign in again.', 'Sign in to SeAT with that character, or pick another under Programmes & Prices');
                }

                continue;
            }

            // A corporation that never made a contract looks the same as one
            // SeAT cannot read, so this waits until a contract is expected.
            $waiting = Order::where('corporation_id', $corporationId)->where('stage', Order::READY)->where('updated_at', '<', now()->subDays(3))->exists();

            if ($waiting && !DB::table('corporation_contracts')->where('corporation_id', $corporationId)->exists()) {
                $findings[] = $this->finding('no_contracts:' . $programme->id, $corporationId, 'SeAT has no contracts of ' . $name, 'Requests are ready to contract, but SeAT has never read a contract of this corporation, so none can be matched.', 'A character with the contracts scope and a role that can read the corporation\'s contracts');
            }
        }

        return $findings;
    }

    /** Shops open to everyone with nothing picked to sell. Sold out is fine. */
    private function shops(): array
    {
        return Programme::with('corporation')->where('enabled', true)->where('shop_enabled', true)->get()
            ->filter(fn ($programme) => !$programme->shop_shelves && !$programme->shop_groups)
            ->map(fn ($programme) => $this->finding(
                'shop_empty:' . $programme->id,
                (int) $programme->corporation_id,
                'The public shop of ' . ($programme->corporation->name ?? '#' . $programme->corporation_id) . ' has nothing in it',
                'It\'s open, but no shelves or blueprints are picked for it, so visitors see an empty page.',
                'Programmes & Prices > Public shop: pick what is for sale, or close it'
            ))
            ->values()
            ->all();
    }

    /** Shelves that stay empty because no container has the name. */
    private function containers(): array
    {
        $findings = [];

        foreach (BlueprintContainerConfig::with('corporation')->where('enabled', true)->get()->groupBy('corporation_id') as $corporationId => $rules) {
            $names = DB::table('corporation_assets')->where('corporation_id', $corporationId)->whereNotNull('name')->where('name', '<>', '')->distinct()->pluck('name');

            // Without names the assets have not been read yet.
            if ($names->isEmpty()) {
                continue;
            }

            $lost = $rules->reject(fn ($rule) => $names->contains(fn ($name) => $rule->coversName($name)))->values();

            if ($lost->isNotEmpty()) {
                $findings[] = $this->finding(
                    'containers_unmatched:' . $this->ids($lost),
                    (int) $corporationId,
                    $lost->count() === 1 ? 'A container configuration matches nothing' : $lost->count() . ' container configurations match nothing',
                    'No container of ' . ($rules->first()->corporation->name ?? '#' . $corporationId) . ' has this name, so the shelf stays empty: ' . $this->named($lost, 'container_name') . '. Capitals and spaces count.',
                    'Settings > Container Configurations: correct the name, or switch it off'
                );
            }
        }

        return $findings;
    }

    /** Switches that are on but can never go off. */
    private function idleWebhooks(): array
    {
        $programmes = Programme::where('enabled', true)->get(['id', 'corporation_id']);
        $watched = DB::table('blueprint_stock_thresholds')->where('minimum', '>', 0)->distinct()->pluck('programme_id');
        $findings = [];

        foreach (WebhookConfig::where('enabled', true)->get() as $webhook) {
            $on = array_filter(self::NEEDS_PROGRAMME, fn ($event) => $webhook->{'notify_' . $event});
            $own = $webhook->corporation_id === null ? $programmes : $programmes->where('corporation_id', $webhook->corporation_id);
            $corporationId = $webhook->corporation_id === null ? null : (int) $webhook->corporation_id;

            if ($on !== [] && $own->isEmpty()) {
                $findings[] = $this->finding('webhook_no_programme:' . $webhook->id, $corporationId, 'Webhook "' . $webhook->name . '" waits for something that can\'t happen', 'It is ticked for contracts, finished copies or stock. Those need a programme that is switched on, and there is none.', 'Programmes & Prices, or untick them in Settings > Webhooks');
            } elseif (array_intersect($on, ['stock_low', 'stock_summary']) !== [] && $own->whereIn('id', $watched)->isEmpty()) {
                $findings[] = $this->finding('webhook_no_minimum:' . $webhook->id, $corporationId, 'Webhook "' . $webhook->name . '" never hears about low stock', 'It is ticked for stock, but no price class or blueprint has a minimum.', 'Set a minimum under Programmes & Prices or Stock, or untick it in Settings > Webhooks');
            }
        }

        return $findings;
    }

    /** Requesters who should hear about their request, with nothing there to reach them. */
    private function requesterPings(): array
    {
        $state = $this->members->state();
        $findings = [];

        if ($state['status'] !== DiscordMembers::READY) {
            $why = $state['status'] === DiscordMembers::MISSING ? 'SeAT Connector isn\'t installed.' : 'SeAT Connector\'s Discord driver has no working bot.';

            foreach (Programme::with('corporation')->where('enabled', true)->get()->filter(fn ($programme) => !empty($programme->dm_events)) as $programme) {
                $findings[] = $this->finding('dm_no_bot:' . $programme->id, (int) $programme->corporation_id, 'Private messages of ' . ($programme->corporation->name ?? '#' . $programme->corporation_id) . ' can\'t be sent', 'The programme sends requesters private messages, but ' . $why, 'Set up Discord in SeAT Connector, or untick them under Programmes & Prices');
            }
        }

        if ($state['status'] === DiscordMembers::MISSING) {
            foreach (WebhookConfig::where('enabled', true)->get() as $webhook) {
                if (array_filter($webhook->requester_events ?? [], fn ($event) => $webhook->{'notify_' . $event}) !== []) {
                    $findings[] = $this->finding('mention_no_connector:' . $webhook->id, $webhook->corporation_id === null ? null : (int) $webhook->corporation_id, 'Webhook "' . $webhook->name . '" can\'t mention requesters', 'It is ticked to mention them, but who is who on Discord comes from SeAT Connector, and that isn\'t installed.', 'Install SeAT Connector, or untick it in Settings > Webhooks');
                }
            }
        }

        return $findings;
    }

    /**
     * Webhooks Discord says are gone. Reading one posts nothing. Only 401 and
     * 404 count, and only from Discord: Slack answers a read with an error
     * whether the webhook works or not.
     */
    private function goneWebhooks(): array
    {
        $deadline = microtime(true) + self::PROBE_SECONDS;
        $findings = [];

        foreach (WebhookConfig::where('enabled', true)->get() as $webhook) {
            if (microtime(true) > $deadline) {
                break;
            }

            if (!preg_match('#^https://([a-z]+\.)?discord(app)?\.com/api/#i', (string) $webhook->webhook_url)) {
                continue;
            }

            try {
                $status = Http::timeout(8)->get($webhook->webhook_url)->status();
            } catch (\Throwable $e) {
                continue;
            }

            if ($status === 401 || $status === 404) {
                $findings[] = $this->finding('webhook_gone:' . $webhook->id, $webhook->corporation_id === null ? null : (int) $webhook->corporation_id, 'Discord no longer knows the webhook "' . $webhook->name . '"', 'It was deleted, or its address no longer works. Everything sent to it is lost.', 'Settings > Webhooks: paste a new address, or switch it off');
            }
        }

        return $findings;
    }

    private function finding(string $key, ?int $corporationId, string $title, string $detail, string $action): array
    {
        return ['key' => $key, 'corporation_id' => $corporationId, 'title' => $title, 'detail' => $detail, 'action' => $action];
    }

    private function ids(Collection $rows): string
    {
        return $rows->pluck('id')->sort()->implode(',');
    }

    private function named(Collection $rows, string $column): string
    {
        $more = $rows->count() - self::NAMED;

        return $rows->take(self::NAMED)->pluck($column)->map(fn ($name) => '"' . $name . '"')->implode(', ') . ($more > 0 ? ' and ' . $more . ' more' : '');
    }
}

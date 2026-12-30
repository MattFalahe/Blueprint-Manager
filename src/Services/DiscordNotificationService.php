<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\WebhookConfig;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Destination;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DiscordNotificationService
{
    /** Discord allows 1024 characters in a field, about this many lines. */
    private const MOST_LINES = 12;

    public function __construct(private DiscordMembers $members)
    {
    }

    /**
     * A guest only typed a name, and whoever reads this has to see that it
     * isn't a member. The link shows who it is.
     */
    private function requester(Order $order): string
    {
        if (!$order->isGuest()) {
            return $order->requester() . ($order->from_shop ? ' (public shop)' : '');
        }

        $corporate = $order->guest_corporation_id !== null;
        $link = 'https://zkillboard.com/' . ($corporate ? 'corporation/' . $order->guest_corporation_id : 'character/' . $order->character_id) . '/';

        return '[' . $order->requester() . '](' . $link . ")\n" . ($corporate ? 'Corporation, ordered' : 'Ordered') . ' in the public shop without a SeAT account';
    }

    /**
     * One message for a whole request, however many blueprints are in it.
     *
     * @param  array{lines?: \Illuminate\Support\Collection, actor?: int|null, notes?: string|null}  $about
     */
    public function notifyOrder(Order $order, string $action, array $about = []): void
    {
        try {
            $webhooks = $this->webhooksFor($order->corporation_id, $action);

            if ($webhooks->isEmpty()) {
                return;
            }

            $fields = [
                $this->blueprintsField($about['lines'] ?? $order->lines()->where('status', '<>', 'rejected')->get()),
                $this->field('Requested by', $this->requester($order), true),
                $this->field('Corporation', $order->corporation->name ?? 'Unknown', true),
                $this->priceField($order),
            ];

            if ($order->destination_name) {
                $fields[] = $this->placeField($order);
            }
            if ($action === 'created' && $order->notes) {
                // A stranger could hide an address behind a harmless looking link.
                $fields[] = $this->field('Notes', $order->user_id === Order::GUEST ? str_replace('](', '] (', $order->notes) : $order->notes);
            }
            if (!empty($about['actor'])) {
                $fields[] = $this->field($this->getResponderLabel($action), DB::table('character_infos')->where('character_id', $about['actor'])->value('name') ?? 'Unknown');
            }
            if (!empty($about['notes'])) {
                $fields[] = $this->field('💬 Response', $about['notes']);
            }
            if ($action === 'ready') {
                $fields[] = $this->field('Contract description', '`' . $order->order_key . '`');
            }
            if ($action === 'contract_flagged') {
                $fields[] = $this->field('What to check', $this->listed(OrderFlags::describe($order->flags_json ?? [])));
            }

            $this->post($webhooks, $action, [
                'title' => $this->getTitle($action),
                'color' => $this->getColor($action),
                'timestamp' => now()->toIso8601String(),
                'url' => route('blueprint-manager.requests'),
                'fields' => $fields,
                'footer' => ['text' => 'Request ' . $order->order_key],
            ], (int) $order->user_id);
        } catch (\Throwable $e) {
            Log::error('Discord notification error', ['action' => $action, 'order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * @param  array  $rows  StockService rows
     */
    public function notifyStock(Programme $programme, string $action, array $rows): void
    {
        try {
            $webhooks = $this->webhooksFor($programme->corporation_id, $action);

            if ($webhooks->isEmpty()) {
                return;
            }

            // The emptiest first, since a long list gets cut.
            usort($rows, fn ($a, $b) => [$a['free'], $a['name']] <=> [$b['free'], $b['name']]);

            $this->post($webhooks, $action, [
                'title' => $this->getTitle($action),
                'color' => $this->getColor($action),
                'timestamp' => now()->toIso8601String(),
                'url' => route('blueprint-manager.stock'),
                'fields' => [
                    $this->field('Free copies', $this->listed(array_map(fn ($row) => sprintf(
                        '%s: %d of %d%s',
                        $row['name'],
                        $row['free'],
                        $row['minimum'],
                        $row['copying'] ? ', ' . $row['copying'] . ' being copied' : ''
                    ), $rows))),
                    $this->field('Corporation', $programme->corporation->name ?? 'Unknown'),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Discord notification error', ['action' => $action, 'programme_id' => $programme->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * @return bool Whether the webhook took it
     */
    public function notifyHealth(WebhookConfig $webhook, array $findings): bool
    {
        $count = count($findings);

        return $this->post([$webhook], 'plugin_health', [
            'title' => $count === 0 ? '✅ Blueprint Manager: nothing left to look at' : '🩺 Blueprint Manager: ' . $count . ($count === 1 ? ' thing' : ' things') . ' to look at',
            'description' => $count === 0 ? 'Everything reported before is fixed.' : 'This looks set up, but won\'t work.',
            'color' => $count === 0 ? 5763719 : 16098851,
            'timestamp' => now()->toIso8601String(),
            'fields' => array_map(fn ($finding) => $this->field(
                $this->truncate($finding['title'], 250),
                $finding['detail'] . "\n**Where:** " . $finding['action']
            ), array_slice($findings, 0, 10)),
            'footer' => ['text' => 'Plugin health' . ($count > 10 ? ', ' . ($count - 10) . ' more not shown' : '')],
        ]) === 1;
    }

    public function placeField(Order $order): array
    {
        return $this->field($order->destination_kind === Destination::PICKUP ? 'Pick up at' : 'Deliver to', $order->destination_name, true);
    }

    public function field(string $name, string $value, bool $inline = false): array
    {
        return ['name' => $name, 'value' => $this->truncate($value, 1024), 'inline' => $inline];
    }

    public function blueprintsField($lines): array
    {
        return $this->field('Blueprints', $this->listed($lines->load('blueprintType')->map(fn ($line) => sprintf(
            '%d x %s (ME %d, TE %d, %d %s)%s',
            $line->quantity,
            $line->blueprintType->typeName ?? '#' . $line->blueprint_type_id,
            $line->me,
            $line->te,
            $line->runs,
            $line->runs === 1 ? 'run' : 'runs',
            $line->source === BasketLine::ORDER ? ', to be copied' : ''
        ))->all()));
    }

    public function priceField(Order $order): array
    {
        return $this->field('Price', $order->total === null ? 'On request' : ($order->total > 0 ? number_format($order->total) . ' ISK' : 'Free'), true);
    }

    private function listed(array $lines): string
    {
        $more = count($lines) - self::MOST_LINES;

        return implode("\n", array_slice($lines, 0, self::MOST_LINES)) . ($more > 0 ? "\nand " . $more . ' more' : '');
    }
    /**
     * Send notification when a request is created
     */
    public function notifyRequestCreated(BlueprintRequest $request)
    {
        $this->sendNotification($request, 'created');
    }

    /**
     * Send notification when a request is approved
     */
    public function notifyRequestApproved(BlueprintRequest $request, $approverName, $notes = null)
    {
        $this->sendNotification($request, 'approved', [
            'responder_name' => $approverName,
            'notes' => $notes
        ]);
    }

    /**
     * Send notification when a request is rejected
     */
    public function notifyRequestRejected(BlueprintRequest $request, $rejectorName, $notes = null)
    {
        $this->sendNotification($request, 'rejected', [
            'responder_name' => $rejectorName,
            'notes' => $notes
        ]);
    }

    /**
     * Send notification when a request is fulfilled
     */
    public function notifyRequestFulfilled(BlueprintRequest $request, $fulfillerName, $notes = null)
    {
        $this->sendNotification($request, 'fulfilled', [
            'responder_name' => $fulfillerName,
            'notes' => $notes
        ]);
    }

    /**
     * Main notification method
     */
    protected function sendNotification(BlueprintRequest $request, string $action, array $additionalData = [])
    {
        try {
            // Load relationships
            $request->load(['character', 'corporation', 'blueprintType', 'approver', 'rejector', 'fulfiller']);

            // Get applicable webhooks
            $webhooks = $this->webhooksFor($request->corporation_id, $action);

            $this->post($webhooks, $action, $this->buildEmbed($request, $action, $additionalData));
        } catch (\Exception $e) {
            Log::error('Discord notification error', [
                'action' => $action,
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * @param  int|null  $requester  SeAT account to mention where a webhook asks for it
     * @return int How many webhooks took it
     */
    protected function post($webhooks, string $action, array $embed, ?int $requester = null): int
    {
        $taken = 0;
        $wanted = $requester !== null && collect($webhooks)->contains(fn ($webhook) => in_array($action, $webhook->requester_events ?? [], true));
        $mention = $wanted ? $this->members->mention($requester) : null;

        foreach ($webhooks as $webhook) {
            try {
                // Override the bot username so the message shows the plugin
                // name, not whatever the webhook happens to be named in Discord.
                $payload = [
                    'username' => 'Blueprint Manager',
                    'embeds' => [$embed],
                ];
                
                $pings = array_filter([
                    $this->getRolePing($webhook, $action),
                    in_array($action, $webhook->requester_events ?? [], true) ? $mention : null,
                ]);
                if ($pings) {
                    $payload['content'] = implode(' ', $pings);
                }
                
                $response = Http::timeout(10)->post($webhook->webhook_url, $payload);

                if ($response->successful()) {
                    $taken++;
                } else {
                    Log::warning('Discord webhook failed', [
                        'webhook_id' => $webhook->id,
                        'status' => $response->status(),
                        'response' => $response->body()
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Discord webhook error', [
                    'webhook_id' => $webhook->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $taken;
    }

    /**
     * Get webhooks that should receive this notification
     */
    protected function webhooksFor(int $corporationId, string $action)
    {
        $notifyField = 'notify_' . $action;

        return WebhookConfig::where('enabled', true)
            ->where($notifyField, true)
            ->where(function ($query) use ($corporationId) {
                $query->whereNull('corporation_id')
                    ->orWhere('corporation_id', $corporationId);
            })
            ->get();
    }

    /**
     * Get role ping for the action if configured
     */
    protected function getRolePing(WebhookConfig $webhook, string $action): ?string
    {
        $roleField = 'ping_role_' . $action;
        $roleId = $webhook->$roleField;

        if (!$roleId) {
            return null;
        }

        // Discord role mention format: <@&role_id>
        return "<@&{$roleId}>";
    }

    /**
     * Build Discord embed
     */
    protected function buildEmbed(BlueprintRequest $request, string $action, array $additionalData = [])
    {
        $embed = [
            'title' => $this->getTitle($action),
            'color' => $this->getColor($action),
            'timestamp' => now()->toIso8601String(),
            'fields' => []
        ];

        // Blueprint Information
        $blueprintValue = $request->blueprintType->typeName ?? 'Unknown';
        
        // Add quantity and runs to blueprint line for compact display
        $quantityText = $request->quantity . ($request->runs ? ' × ' . $request->runs . ' run' . ($request->runs > 1 ? 's' : '') : '');
        
        $embed['fields'][] = [
            'name' => 'Blueprint',
            'value' => $blueprintValue,
            'inline' => false
        ];

        $embed['fields'][] = [
            'name' => 'Quantity',
            'value' => $quantityText,
            'inline' => false
        ];

        // Requested By and Corporation on same line
        $embed['fields'][] = [
            'name' => 'Requested by',
            'value' => $request->character->name ?? 'Unknown',
            'inline' => true
        ];

        $embed['fields'][] = [
            'name' => 'Corporation',
            'value' => $request->corporation->name ?? 'Unknown',
            'inline' => true
        ];

        // Request Notes
        if ($request->notes) {
            $embed['fields'][] = [
                'name' => 'Notes',
                'value' => $this->truncate($request->notes, 1024),
                'inline' => false
            ];
        }

        // Action-specific fields (for approved/rejected/fulfilled)
        if (isset($additionalData['responder_name'])) {
            $actionLabel = $this->getResponderLabel($action);
            $embed['fields'][] = [
                'name' => $actionLabel,
                'value' => $additionalData['responder_name'],
                'inline' => false
            ];
        }

        // Response Notes (keep emoji here as it's important feedback)
        if (isset($additionalData['notes']) && $additionalData['notes']) {
            $embed['fields'][] = [
                'name' => '💬 Response',
                'value' => $this->truncate($additionalData['notes'], 1024),
                'inline' => false
            ];
        }

        // Clean, compact footer
        $embed['footer'] = [
            'text' => 'Request #' . $request->id . ' • ' . $request->created_at->format('M d, g:i A')
        ];

        return $embed;
    }

    /**
     * Get title based on action
     */
    protected function getTitle(string $action): string
    {
        $titles = [
            'created' => '✨ New Blueprint Request',
            'approved' => '✅ Blueprint Request Approved',
            'rejected' => '❌ Blueprint Request Rejected',
            'fulfilled' => '✨ Blueprint Request Fulfilled',
            'ready' => '📦 Copies Ready to Contract',
            'contract_flagged' => '⚠️ Contract Needs a Look',
            'stock_low' => '📉 Blueprint Copies Running Low',
            'stock_summary' => '📋 Blueprints Below Their Minimum'
        ];

        return $titles[$action] ?? 'Blueprint Request Update';
    }

    /**
     * Get color based on action
     */
    public function getColor(string $action): int
    {
        $colors = [
            'created' => 3447003,   // Blue
            'approved' => 5763719,  // Green
            'rejected' => 15158332, // Red
            'fulfilled' => 10181046, // Purple
            'ready' => 1752220,      // Teal
            'contract_flagged' => 16098851, // Amber
            'stock_low' => 16098851,
            'stock_summary' => 16098851
        ];

        return $colors[$action] ?? 3447003;
    }

    /**
     * Get responder label based on action
     */
    protected function getResponderLabel(string $action): string
    {
        $labels = [
            'approved' => 'Approved by',
            'rejected' => 'Rejected by',
            'fulfilled' => 'Fulfilled by'
        ];

        return $labels[$action] ?? 'Processed by';
    }

    /**
     * Truncate text to specified length
     */
    protected function truncate(string $text, int $length): string
    {
        if (strlen($text) <= $length) {
            return $text;
        }

        return mb_strcut($text, 0, $length - 3) . '...';
    }
}

<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\Destination;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Requests as the page shows them. One from before 3.0 is a single blueprint
 * without an order; it is given the same shape, with fewer things to do on it.
 */
class RequestPresenter
{
    private const SINGLE_STAGES = [
        'pending' => Order::SENT,
        'approved' => Order::APPROVED,
        'fulfilled' => Order::DELIVERED,
        'rejected' => Order::REJECTED,
    ];

    /**
     * @param  int[]|null  $manageable
     */
    public function orders(Collection $orders, int $userId, ?array $manageable): array
    {
        $orders->load(['character', 'corporation', 'programme', 'lines.blueprintType']);
        $lineIds = $orders->flatMap(fn ($order) => $order->lines->pluck('id'));
        $held = Hold::where('kind', Hold::REQUEST)->whereIn('line_id', $lineIds)->groupBy('line_id')->selectRaw('line_id, COUNT(*) as held')->pluck('held', 'line_id');
        $jobs = DB::table('blueprint_order_jobs')
            ->leftJoin('corporation_industry_jobs', 'corporation_industry_jobs.job_id', '=', 'blueprint_order_jobs.job_id')
            ->whereIn('blueprint_order_jobs.line_id', $lineIds)
            ->get(['blueprint_order_jobs.line_id', 'blueprint_order_jobs.job_id', 'corporation_industry_jobs.status', 'corporation_industry_jobs.end_date', 'corporation_industry_jobs.runs', 'corporation_industry_jobs.licensed_runs'])
            ->groupBy('line_id');
        $cancelledTypes = $orders->flatMap(fn ($order) => array_column($order->cancelled_lines ?? [], 'blueprint_type_id'))->unique();
        $names = DB::table('invTypes')->whereIn('typeID', $cancelledTypes)->pluck('typeName', 'typeID');
        $issuers = DB::table('character_infos')
            ->whereIn('character_id', $orders->pluck('programme.issuer_character_id')->filter()->unique())
            ->pluck('name', 'character_id');

        return $orders->map(function ($order) use ($userId, $manageable, $held, $jobs, $names, $issuers) {
            $manages = BlueprintAccessService::covers($manageable, $order->corporation_id);
            $beforeContract = $order->isOpen() && $order->stage !== Order::CONTRACT_SENT;

            $lines = $order->stage === Order::CANCELLED
                ? collect($order->cancelled_lines)->map(fn ($line) => $this->line((object) ($line + ['id' => null, 'status' => 'cancelled', 'response_notes' => null]), $names[$line['blueprint_type_id']] ?? null))
                : $order->lines->map(fn ($line) => $this->line($line, $line->blueprintType->typeName ?? null) + [
                    'held' => (int) ($held[$line->id] ?? 0),
                    // Nothing is set aside for a guest until it's approved, so whoever approves needs to know it's still there.
                    'free' => $manages && $order->from_shop && $order->stage === Order::SENT && $line->status === 'pending' && ($held[$line->id] ?? 0) < $line->quantity
                        ? count(app(ShopStock::class)->copies($order->programme, $line->blueprint_type_id, $line->me, $line->te, $line->runs))
                        : null,
                    'jobs' => $manages ? collect($jobs->get($line->id))->map(fn ($job) => [
                        'id' => (int) $job->job_id,
                        'status' => $job->status,
                        'copies' => (int) $job->runs,
                        'runs' => (int) $job->licensed_runs,
                        'end' => $job->end_date ? strtotime($job->end_date . ' UTC') : null,
                    ])->all() : [],
                ]);

            return [
                'id' => $order->id,
                'single' => false,
                'key' => $order->order_key,
                'corporation' => $order->corporation->name ?? 'Unknown',
                'character' => $order->requester(),
                'shop' => $order->from_shop ? ($order->user_id === Order::GUEST ? 'guest' : 'member') : null,
                'character_id' => $order->character_id,
                'guest' => $order->isGuest() ? [
                    'corporate' => $order->guest_corporation_id !== null,
                    'id' => $order->guest_corporation_id ?? $order->character_id,
                ] : null,
                'stage' => $order->stage,
                'lines' => $lines->values()->all(),
                'priced' => $order->programme_id !== null || $order->total !== null,
                'total' => $order->total,
                'hauling' => $order->hauling_fee,
                'destination' => $order->destination_name,
                'pickup' => $order->destination_kind === Destination::PICKUP,
                'notes' => $order->notes,
                'response' => $order->response_notes,
                'sent' => $order->sent_at?->getTimestamp(),
                'contract_id' => $order->contract_id,
                'flags' => $manages || $userId === $order->user_id ? OrderFlags::describe($order->flags_json ?? []) : [],
                'issuer' => $order->programme === null ? null : ($order->programme->contract_issuer === Programme::ISSUER_CHARACTER
                    ? ($issuers[$order->programme->issuer_character_id] ?? null)
                    : ($order->corporation->name ?? null)),
                'can' => [
                    'approve' => $manages && $order->stage === Order::SENT,
                    'reject' => $manages && $beforeContract,
                    'ready' => $manages && in_array($order->stage, Order::MAKING, true),
                    'deliver' => $manages && in_array($order->stage, [Order::APPROVED, Order::COPYING, Order::READY, Order::CONTRACT_SENT], true),
                    'jobs' => $manages && in_array($order->stage, Order::MAKING, true),
                    'cancel' => $userId === $order->user_id && $beforeContract,
                    'delete' => false,
                ],
            ];
        })->all();
    }

    /**
     * @param  int[]  $ownCharacterIds
     * @param  int[]|null  $manageable
     */
    public function singles(Collection $requests, array $ownCharacterIds, ?array $manageable): array
    {
        $requests->load(['character', 'corporation', 'blueprintType']);

        return $requests->map(function ($request) use ($ownCharacterIds, $manageable) {
            $manages = BlueprintAccessService::covers($manageable, $request->corporation_id);
            $own = in_array($request->character_id, $ownCharacterIds, true);

            return [
                'id' => $request->id,
                'single' => true,
                'key' => null,
                'corporation' => $request->corporation->name ?? 'Unknown',
                'character' => $request->character->name ?? 'Unknown',
                'shop' => null,
                'character_id' => $request->character_id,
                'stage' => self::SINGLE_STAGES[$request->status],
                'lines' => [$this->line($request, $request->blueprintType->typeName ?? null) + ['held' => 0, 'free' => null, 'jobs' => []]],
                'priced' => false,
                'total' => null,
                'hauling' => 0,
                'destination' => null,
                'pickup' => true,
                'notes' => $request->notes,
                'response' => $request->response_notes,
                'sent' => $request->created_at?->getTimestamp(),
                'contract_id' => null,
                'flags' => [],
                'issuer' => null,
                'can' => [
                    'approve' => $manages && $request->status === 'pending',
                    'reject' => $manages && $request->status === 'pending',
                    'ready' => false,
                    'deliver' => $manages && $request->status === 'approved',
                    'jobs' => false,
                    'cancel' => false,
                    'delete' => ($own || $manages) && in_array($request->status, ['pending', 'rejected'], true),
                ],
            ];
        })->all();
    }

    private function line(object $line, ?string $name): array
    {
        return [
            'id' => $line->id,
            'type_id' => $line->blueprint_type_id,
            'name' => $name ?? '#' . $line->blueprint_type_id,
            'to_make' => $line->source === BasketLine::ORDER,
            'copying' => $line->source === BasketLine::ORDER ? app(Recipes::class)->copyTime($line->blueprint_type_id, $line->runs, $line->quantity) : null,
            'quantity' => $line->quantity,
            'runs' => $line->runs,
            'me' => $line->me,
            'te' => $line->te,
            'price' => $line->price,
            'status' => $line->status,
            'response' => $line->response_notes,
        ];
    }
}

<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Order;
use BlueprintManager\Services\BlueprintAccessService;
use BlueprintManager\Services\CopyJobTracker;
use BlueprintManager\Services\DiscordNotificationService;
use BlueprintManager\Services\OrderService;
use BlueprintManager\Services\RequestEvents;
use BlueprintManager\Services\RequestPresenter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class BlueprintRequestController extends Controller
{
    use ActsForCorporations;

    /** Newest first, so a long history can't slow the page down. */
    private const MOST_ROWS = 1000;

    public function __construct(
        private BlueprintAccessService $access,
        private OrderService $orders,
        private CopyJobTracker $jobs,
        private RequestEvents $events,
        private DiscordNotificationService $discord
    ) {
    }

    public function index()
    {
        return view('blueprint-manager::requests', [
            'canWatch' => $this->access->watchableCorporationIds() !== [],
            'canRequest' => auth()->user()->can('blueprint-manager.request'),
        ]);
    }

    /**
     * The user's own requests, or everyone's in the corporations they handle.
     */
    public function data(Request $request, RequestPresenter $presenter)
    {
        $own = $request->get('scope') !== 'all';
        $characterIds = DB::table('refresh_tokens')
            ->where('user_id', auth()->id())
            ->whereNull('deleted_at')
            ->pluck('character_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $corporationIds = $this->access->watchableCorporationIds();
        $manageable = $this->access->manageableCorporationIds();

        $orders = Order::where('stage', '<>', Order::BASKET)
            ->when($own, fn ($query) => $query->where('user_id', auth()->id()))
            ->when(!$own && $corporationIds !== null, fn ($query) => $query->whereIn('corporation_id', $corporationIds))
            ->orderByDesc('sent_at')
            ->limit(self::MOST_ROWS)
            ->get();

        $singles = BlueprintRequest::whereNull('order_id')
            ->when($own, fn ($query) => $query->whereIn('character_id', $characterIds))
            ->when(!$own && $corporationIds !== null, fn ($query) => $query->whereIn('corporation_id', $corporationIds))
            ->orderByDesc('created_at')
            ->limit(self::MOST_ROWS)
            ->get();

        return response()->json([
            'success' => true,
            'requests' => array_merge(
                $presenter->orders($orders, (int) auth()->id(), $manageable),
                $presenter->singles($singles, $characterIds, $manageable)
            ),
        ]);
    }

    public function approve(Request $request, Order $order)
    {
        $this->allow('manageable', $order->corporation_id);
        $this->orders->approve($order, $this->actingCharacterId(), $this->notes($request));

        return $this->done('approved');
    }

    public function reject(Request $request, Order $order)
    {
        $this->allow('manageable', $order->corporation_id);
        $this->orders->reject($order, $this->actingCharacterId(), $this->notes($request, true));

        return $this->done('rejected');
    }

    public function rejectLine(Request $request, Order $order, int $lineId)
    {
        $this->allow('manageable', $order->corporation_id);
        $this->orders->rejectLine($order, $lineId, $this->actingCharacterId(), $this->notes($request, true));

        return $this->done('line_rejected');
    }

    public function ready(Order $order)
    {
        $this->allow('manageable', $order->corporation_id);
        $this->orders->markReady($order);

        return $this->done('ready');
    }

    public function deliver(Request $request, Order $order)
    {
        $this->allow('manageable', $order->corporation_id);
        $this->orders->deliver($order, $this->actingCharacterId(), $this->notes($request));

        return $this->done('delivered');
    }

    public function cancel(Order $order)
    {
        if ($order->user_id !== (int) auth()->id()) {
            throw Refused::because('no_access', [], 403);
        }

        $this->orders->cancel($order);

        return $this->done('cancelled');
    }

    public function jobs(Order $order, int $lineId)
    {
        $line = $this->lineToMake($order, $lineId);

        return response()->json([
            'success' => true,
            'jobs' => $this->jobs->candidates($line)->map(fn ($job) => [
                'id' => (int) $job->job_id,
                'copies' => (int) $job->runs,
                'runs' => (int) $job->licensed_runs,
                'status' => $job->status,
                'end' => strtotime($job->end_date . ' UTC'),
            ])->all(),
        ]);
    }

    public function linkJob(Request $request, Order $order, int $lineId)
    {
        $line = $this->lineToMake($order, $lineId);
        $jobId = (int) $request->validate(['job_id' => 'required|integer'])['job_id'];

        $this->jobs->link($line, $jobId, (int) auth()->id());
        $this->orders->refreshMaking($order);

        return $this->done('job_linked');
    }

    public function unlinkJob(Order $order, int $jobId)
    {
        $this->allow('manageable', $order->corporation_id);
        DB::table('blueprint_order_jobs')->where('order_id', $order->id)->where('job_id', $jobId)->delete();

        if (in_array($order->stage, Order::MAKING, true)) {
            $this->orders->refreshMaking($order);
        }

        return $this->done('job_unlinked');
    }

    // Requests from before 3.0: one blueprint each, no basket, no contract check.

    public function approveSingle(Request $request, BlueprintRequest $blueprintRequest)
    {
        $actor = $this->single($blueprintRequest, 'pending');
        $blueprintRequest->approve($actor, $notes = $this->notes($request));
        $this->discord->notifyRequestApproved($blueprintRequest, $this->characterName($actor), $notes);
        $this->events->publish('approved', $blueprintRequest, $actor);

        return $this->done('approved');
    }

    public function rejectSingle(Request $request, BlueprintRequest $blueprintRequest)
    {
        $actor = $this->single($blueprintRequest, 'pending');
        $blueprintRequest->reject($actor, $notes = $this->notes($request, true));
        $this->discord->notifyRequestRejected($blueprintRequest, $this->characterName($actor), $notes);
        $this->events->publish('rejected', $blueprintRequest, $actor);

        return $this->done('rejected');
    }

    public function fulfillSingle(Request $request, BlueprintRequest $blueprintRequest)
    {
        $actor = $this->single($blueprintRequest, 'approved');
        $blueprintRequest->fulfill($actor, $notes = $this->notes($request));
        $this->discord->notifyRequestFulfilled($blueprintRequest, $this->characterName($actor), $notes);
        $this->events->publish('fulfilled', $blueprintRequest, $actor);

        return $this->done('delivered');
    }

    public function destroySingle(BlueprintRequest $blueprintRequest)
    {
        $own = DB::table('refresh_tokens')
            ->where('user_id', auth()->id())
            ->whereNull('deleted_at')
            ->where('character_id', $blueprintRequest->character_id)
            ->exists();

        if (!$own) {
            $this->allow('manageable', $blueprintRequest->corporation_id);
        }

        if ($blueprintRequest->order_id !== null || !in_array($blueprintRequest->status, ['pending', 'rejected'], true)) {
            throw Refused::because('moved_on', [], 409);
        }

        $blueprintRequest->delete();

        return $this->done('deleted');
    }

    private function single(BlueprintRequest $request, string $status): int
    {
        $this->allow('manageable', $request->corporation_id);

        if ($request->order_id !== null || $request->status !== $status) {
            throw Refused::because('moved_on', [], 409);
        }

        return $this->actingCharacterId();
    }

    private function lineToMake(Order $order, int $lineId): BlueprintRequest
    {
        $this->allow('manageable', $order->corporation_id);

        if (!in_array($order->stage, Order::MAKING, true)) {
            throw Refused::because('moved_on', [], 409);
        }

        return $order->lines()->where('source', BasketLine::ORDER)->where('status', 'approved')->findOrFail($lineId);
    }

    private function notes(Request $request, bool $required = false): ?string
    {
        return $request->validate(['notes' => ($required ? 'required' : 'nullable') . '|string|max:1000'])['notes'] ?? null;
    }

    private function characterName(int $characterId): string
    {
        return DB::table('character_infos')->where('character_id', $characterId)->value('name') ?? 'Unknown';
    }

    private function done(string $what)
    {
        return response()->json(['success' => true, 'message' => trans('blueprint-manager::orders.done.' . $what)]);
    }
}

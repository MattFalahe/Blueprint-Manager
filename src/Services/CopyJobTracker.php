<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Follows ordered copies through the corporation's copy jobs.
 *
 * A job's runs are the copies it makes and its licensed runs the runs on each,
 * so a job for the same blueprint with both numbers equal is taken to be the
 * one for the oldest request still waiting.
 */
class CopyJobTracker
{
    private const ACTIVITY_COPY = 5;
    private const RUNNING = ['active', 'paused', 'ready'];

    public function __construct(private OrderService $orders, private HoldService $holds)
    {
    }

    public function track(Programme $programme): void
    {
        $lines = $this->openLines($programme->corporation_id);

        if ($lines->isEmpty()) {
            return;
        }

        $this->dropFailedJobs($lines);
        $this->match($programme->corporation_id, $lines);
        $this->collect($programme->corporation_id, $lines);

        foreach (Order::whereIn('id', $lines->pluck('order_id')->unique())->get() as $order) {
            try {
                $this->orders->refreshMaking($order);
            } catch (Refused $e) {
                // A manager moved it on while this ran.
            }
        }
    }

    /**
     * Jobs a manager could link to a line by hand: copying the same blueprint
     * and not spoken for.
     */
    public function candidates(BlueprintRequest $line): Collection
    {
        return $this->jobs($line->corporation_id, [$line->blueprint_type_id])
            ->whereNotIn('job_id', DB::table('blueprint_order_jobs')->select('job_id'))
            ->orderByDesc('start_date')
            ->limit(20)
            ->get();
    }

    public function link(BlueprintRequest $line, int $jobId, int $userId): void
    {
        if (!$this->candidates($line)->contains('job_id', $jobId)) {
            throw Refused::because('job_taken');
        }

        DB::table('blueprint_order_jobs')->insertOrIgnore([
            'order_id' => $line->order_id,
            'line_id' => $line->id,
            'job_id' => $jobId,
            'linked_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function openLines(int $corporationId): Collection
    {
        return BlueprintRequest::query()
            ->join('blueprint_orders', 'blueprint_orders.id', '=', 'blueprint_requests.order_id')
            ->where('blueprint_requests.corporation_id', $corporationId)
            ->where('blueprint_requests.source', BasketLine::ORDER)
            ->where('blueprint_requests.status', 'approved')
            ->whereIn('blueprint_orders.stage', Order::MAKING)
            ->orderBy('blueprint_orders.sent_at')
            ->orderBy('blueprint_requests.id')
            ->get(['blueprint_requests.*', 'blueprint_orders.sent_at']);
    }

    private function dropFailedJobs(Collection $lines): void
    {
        DB::table('blueprint_order_jobs')
            ->whereIn('line_id', $lines->pluck('id'))
            ->whereIn('job_id', DB::table('corporation_industry_jobs')->select('job_id')->whereIn('status', ['cancelled', 'reverted']))
            ->delete();
    }

    private function match(int $corporationId, Collection $lines): void
    {
        $linked = DB::table('blueprint_order_jobs')->whereIn('line_id', $lines->pluck('id'))->pluck('line_id')->flip();
        $waiting = $lines->reject(fn ($line) => $linked->has($line->id));

        if ($waiting->isEmpty()) {
            return;
        }

        $jobs = $this->jobs($corporationId, $waiting->pluck('blueprint_type_id')->unique()->all())
            ->where('start_date', '>=', $waiting->min('sent_at'))
            ->whereNotIn('job_id', DB::table('blueprint_order_jobs')->select('job_id'))
            ->orderBy('start_date')
            ->get()
            ->keyBy('job_id');

        foreach ($waiting as $line) {
            $job = $jobs->first(fn ($job) => (int) $job->blueprint_type_id === $line->blueprint_type_id
                && (int) $job->runs === $line->quantity
                && (int) $job->licensed_runs === $line->runs
                && $job->start_date >= (string) $line->sent_at);

            if ($job) {
                $jobs->forget($job->job_id);
                DB::table('blueprint_order_jobs')->insertOrIgnore([
                    'order_id' => $line->order_id,
                    'line_id' => $line->id,
                    'job_id' => $job->job_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Hold the copies a delivered job made. SeAT doesn't say which ones they
     * are, so it takes the newest free ones that match, the job's own output
     * hangar first.
     */
    private function collect(int $corporationId, Collection $lines): void
    {
        $delivered = DB::table('blueprint_order_jobs')
            ->join('corporation_industry_jobs', 'corporation_industry_jobs.job_id', '=', 'blueprint_order_jobs.job_id')
            ->where('corporation_industry_jobs.corporation_id', $corporationId)
            ->whereIn('blueprint_order_jobs.line_id', $lines->pluck('id'))
            ->where('corporation_industry_jobs.status', 'delivered')
            ->get(['blueprint_order_jobs.line_id', 'corporation_industry_jobs.runs', 'corporation_industry_jobs.licensed_runs', 'corporation_industry_jobs.output_location_id'])
            ->groupBy('line_id');

        foreach ($lines as $line) {
            $jobs = $delivered->get($line->id);

            if (!$jobs) {
                continue;
            }

            $held = Hold::where('kind', Hold::REQUEST)->where('line_id', $line->id)->count();
            $wanted = min($line->quantity, (int) $jobs->sum('runs')) - $held;

            if ($wanted <= 0) {
                continue;
            }

            $copies = DB::table('corporation_blueprints')
                ->where('corporation_id', $corporationId)
                ->where('type_id', $line->blueprint_type_id)
                ->whereIn('runs', $jobs->pluck('licensed_runs')->unique())
                ->where('material_efficiency', $line->me)
                ->where('time_efficiency', $line->te)
                ->whereNotIn('item_id', Hold::counting()->where('corporation_id', $corporationId)->select('item_id'))
                ->get(['item_id', 'location_id'])
                ->sortBy([
                    fn ($a, $b) => $jobs->contains('output_location_id', $b->location_id) <=> $jobs->contains('output_location_id', $a->location_id),
                    fn ($a, $b) => $b->item_id <=> $a->item_id,
                ])
                ->take($wanted)
                ->pluck('item_id')
                ->all();

            Hold::expired()->whereIn('item_id', $copies)->delete();
            $this->holds->keep($copies, $line->order, $line->blueprint_type_id, $line->id);
        }
    }

    private function jobs(int $corporationId, array $typeIds)
    {
        return DB::table('corporation_industry_jobs')
            ->where('corporation_id', $corporationId)
            ->where('activity_id', self::ACTIVITY_COPY)
            ->whereIn('blueprint_type_id', $typeIds)
            ->whereIn('status', array_merge(self::RUNNING, ['delivered']))
            ->select(['job_id', 'blueprint_type_id', 'runs', 'licensed_runs', 'status', 'start_date', 'end_date']);
    }
}

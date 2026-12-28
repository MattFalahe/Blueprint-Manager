<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use BlueprintManager\Services\BlueprintAccessService;
use BlueprintManager\Services\BlueprintTreeService;
use BlueprintManager\Services\PriceList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class BlueprintStatisticsController extends Controller
{
    protected $accessService;

    public function __construct(BlueprintAccessService $accessService)
    {
        $this->accessService = $accessService;
    }

    /**
     * Display statistics page
     */
    public function index()
    {
        try {
            // Get corporations the user has access to
            $userCorpIds = $this->accessService->manageableCorporationIds();
            
            if ($userCorpIds === null) {
                // Superadmin - get all corporations
                $corporations = DB::table('corporation_infos')
                    ->select('corporation_id', 'name')
                    ->orderBy('name')
                    ->get();
            } else {
                // Get only user's corporations
                $corporations = DB::table('corporation_infos')
                    ->whereIn('corporation_id', $userCorpIds)
                    ->select('corporation_id', 'name')
                    ->orderBy('name')
                    ->get();
            }

            // If no corporations found, return empty collection
            if (!$corporations) {
                $corporations = collect([]);
            }

            return view('blueprint-manager::statistics', compact('corporations'));
        } catch (\Exception $e) {
            // Log the error
            \Log::error('Blueprint Manager Statistics Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Return view with empty corporations
            $corporations = collect([]);
            return view('blueprint-manager::statistics', compact('corporations'))
                ->with('error', 'Unable to load statistics. Please check logs for details.');
        }
    }

    /**
     * Get overall statistics
     */
    public function getOverallStats(Request $request)
    {
        $query = $this->filtered($request, BlueprintRequest::query(), 'created_at');
        // These two say their own period, so only the corporation applies.
        $recent = fn (int $days) => $this->ofCorporations($request, BlueprintRequest::query())->where('created_at', '>=', Carbon::now()->subDays($days))->count();
        $counts = (clone $query)->groupBy('status')->selectRaw('status, COUNT(*) as requests')->pluck('requests', 'status');

        return response()->json([
            'total_requests' => $counts->sum(),
            'pending' => (int) $counts->get('pending'),
            'approved' => (int) $counts->get('approved'),
            'fulfilled' => (int) $counts->get('fulfilled'),
            'rejected' => (int) $counts->get('rejected'),
            'unique_requesters' => (clone $query)->distinct()->count('character_id'),
            'last_7_days' => $recent(7),
            'last_30_days' => $recent(30),
        ]);
    }

    /**
     * What went out, for how much, and how long people waited.
     */
    public function getDeliveryStats(Request $request, BlueprintTreeService $tree)
    {
        $orders = $this->filtered($request, Order::query(), 'sent_at');
        $lines = $this->filtered($request, BlueprintRequest::query(), 'created_at')->where('status', '<>', 'rejected');

        $waits = (clone $orders)->where('stage', Order::DELIVERED)->whereNotNull('delivered_at')
            ->get(['sent_at', 'delivered_at'])
            ->map(fn ($order) => $order->sent_at->diffInMinutes($order->delivered_at) / 60);

        $classes = [];
        $prices = [];
        foreach ((clone $lines)->groupBy('corporation_id', 'blueprint_type_id')->selectRaw('corporation_id, blueprint_type_id, SUM(quantity) as copies')->toBase()->get() as $row) {
            $corporationId = (int) $row->corporation_id;
            if (!array_key_exists($corporationId, $prices)) {
                $programme = Programme::ofCorporation($corporationId);
                $prices[$corporationId] = $programme ? PriceList::forProgramme($programme, $tree->tree()) : null;
            }

            $class = $prices[$corporationId]?->rates((int) $row->blueprint_type_id)['class'] ?? null;
            if ($class !== null) {
                $classes[$class] = ($classes[$class] ?? 0) + (int) $row->copies;
            }
        }
        arsort($classes);

        return response()->json([
            'copies' => (int) (clone $lines)->where('status', 'fulfilled')->sum('quantity'),
            'quoted' => (float) (clone $orders)->whereNotIn('stage', [Order::BASKET, Order::REJECTED, Order::CANCELLED])->sum('total'),
            'delivered' => (float) (clone $orders)->where('stage', Order::DELIVERED)->sum('total'),
            // Half were quicker. One forgotten request would pull an average away.
            'hours' => $waits->isEmpty() ? null : round((float) $waits->median(), 1),
            'classes' => array_map(fn ($name, $copies) => ['name' => $name, 'copies' => $copies], array_keys($classes), $classes),
        ]);
    }

    /**
     * Get character statistics
     */
    public function getCharacterStats(Request $request)
    {
        $stats = $this->filtered($request, DB::table('blueprint_requests'), 'blueprint_requests.created_at')
            ->leftJoin('character_infos', 'blueprint_requests.character_id', '=', 'character_infos.character_id')
            ->select(
                'blueprint_requests.character_id',
                // SeAT has no record of most guests of the public shop.
                DB::raw('MAX(COALESCE(character_infos.name, (SELECT guest_name FROM blueprint_orders WHERE blueprint_orders.id = blueprint_requests.order_id))) as character_name'),
                DB::raw('COUNT(*) as total_requests'),
                DB::raw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count"),
                DB::raw("SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count"),
                DB::raw("SUM(CASE WHEN status = 'fulfilled' THEN 1 ELSE 0 END) as fulfilled_count"),
                DB::raw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count"),
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('MAX(blueprint_requests.created_at) as last_request'),
                DB::raw('MIN(blueprint_requests.created_at) as first_request')
            )
            ->groupBy('blueprint_requests.character_id')
            ->orderByDesc('total_requests')
            ->get()
            ->whereNotNull('character_name')
            ->values();

        return response()->json($stats->map(function ($stat) {
            $stat->rejection_rate = $stat->total_requests > 0
                ? round(($stat->rejected_count / $stat->total_requests) * 100, 1)
                : 0;

            $daysSinceFirst = Carbon::parse($stat->first_request)->diffInDays(Carbon::now());
            $stat->requests_per_day = $daysSinceFirst > 0
                ? round($stat->total_requests / $daysSinceFirst, 2)
                : 0;

            $stat->abuse_indicators = [];

            if ($stat->rejection_rate > 50 && $stat->total_requests > 5) {
                $stat->abuse_indicators[] = 'High rejection rate';
            }

            if ($stat->requests_per_day > 5) {
                $stat->abuse_indicators[] = 'High request frequency';
            }

            if ($stat->total_quantity > 1000) {
                $stat->abuse_indicators[] = 'Very high total quantity';
            }

            return $stat;
        }));
    }

    /**
     * Get blueprint popularity statistics
     */
    public function getBlueprintStats(Request $request)
    {
        return response()->json($this->filtered($request, DB::table('blueprint_requests'), 'blueprint_requests.created_at')
            ->join('invTypes', 'blueprint_requests.blueprint_type_id', '=', 'invTypes.typeID')
            ->select(
                'blueprint_requests.blueprint_type_id',
                'invTypes.typeName as blueprint_name',
                DB::raw('COUNT(*) as request_count'),
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('COUNT(DISTINCT character_id) as unique_requesters'),
                DB::raw("SUM(CASE WHEN status = 'fulfilled' THEN 1 ELSE 0 END) as fulfilled_count"),
                DB::raw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count"),
                DB::raw('MAX(blueprint_requests.created_at) as last_requested')
            )
            ->groupBy('blueprint_requests.blueprint_type_id', 'invTypes.typeName')
            ->orderByDesc('request_count')
            ->limit(50)
            ->get());
    }

    /**
     * Only the corporations the user handles, narrowed to the one picked.
     */
    private function ofCorporations(Request $request, $query)
    {
        $corporationIds = $this->accessService->manageableCorporationIds();

        return $query
            ->when($corporationIds !== null, fn ($query) => $query->whereIn('corporation_id', $corporationIds))
            ->when((int) $request->get('corporation_id'), fn ($query, $corporationId) => $query->where('corporation_id', $corporationId));
    }

    private function filtered(Request $request, $query, string $date)
    {
        return $this->ofCorporations($request, $query)
            ->when((int) $request->get('days'), fn ($query, $days) => $query->where($date, '>=', Carbon::now()->subDays($days)));
    }

    /**
     * Get detailed character request history
     */
    public function getCharacterDetails($characterId)
    {
        $userCorpIds = $this->accessService->manageableCorporationIds();
        
        $query = BlueprintRequest::with(['blueprintType', 'corporation'])
            ->where('character_id', $characterId);

        if ($userCorpIds !== null) {
            $query->whereIn('corporation_id', $userCorpIds);
        }

        $requests = $query->orderByDesc('created_at')->get();

        return response()->json($requests);
    }

    /**
     * Get time-based statistics for charts
     */
    public function getTimeSeriesStats($days = 30)
    {
        $userCorpIds = $this->accessService->manageableCorporationIds();
        
        $startDate = Carbon::now()->subDays($days)->startOfDay();
        
        $query = DB::table('blueprint_requests')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending'),
                DB::raw('SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved'),
                DB::raw('SUM(CASE WHEN status = "fulfilled" THEN 1 ELSE 0 END) as fulfilled'),
                DB::raw('SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected')
            )
            ->where('created_at', '>=', $startDate);

        if ($userCorpIds !== null) {
            $query->whereIn('corporation_id', $userCorpIds);
        }

        $stats = $query->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json($stats);
    }

    /**
     * Get corporation-specific statistics
     */
    public function getCorporationStats($corporationId)
    {
        $userCorpIds = $this->accessService->manageableCorporationIds();
        
        // Check access
        if ($userCorpIds !== null && !in_array($corporationId, $userCorpIds)) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $stats = [
            'total_requests' => BlueprintRequest::where('corporation_id', $corporationId)->count(),
            'pending' => BlueprintRequest::where('corporation_id', $corporationId)->where('status', 'pending')->count(),
            'approved' => BlueprintRequest::where('corporation_id', $corporationId)->where('status', 'approved')->count(),
            'fulfilled' => BlueprintRequest::where('corporation_id', $corporationId)->where('status', 'fulfilled')->count(),
            'rejected' => BlueprintRequest::where('corporation_id', $corporationId)->where('status', 'rejected')->count(),
            'unique_requesters' => BlueprintRequest::where('corporation_id', $corporationId)
                ->distinct('character_id')
                ->count('character_id'),
        ];

        return response()->json($stats);
    }

}

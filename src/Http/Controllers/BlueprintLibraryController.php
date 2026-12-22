<?php

namespace BlueprintManager\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use BlueprintManager\Services\BlueprintAccessService;
use BlueprintManager\Services\LibraryStockService;

class BlueprintLibraryController extends Controller
{
    protected $stockService;
    protected $accessService;

    public function __construct(LibraryStockService $stockService, BlueprintAccessService $accessService)
    {
        $this->stockService = $stockService;
        $this->accessService = $accessService;
    }

    /**
     * Display blueprint library page
     */
    public function index()
    {
        $userCorpIds = $this->accessService->visibleCorporationIds();

        $query = DB::table('corporation_infos')
            ->whereIn('corporation_id', DB::table('corporation_blueprints')->select('corporation_id')->distinct())
            ->select('corporation_id', 'name')
            ->orderBy('name');

        if ($userCorpIds !== null) {
            $query->whereIn('corporation_id', $userCorpIds);
        }

        $corporations = $query->get();
        $defaultCorporationId = $this->accessService->defaultCorporationId($corporations->pluck('corporation_id')->all());

        return view('blueprint-manager::library', compact('corporations', 'defaultCorporationId'));
    }

    /**
     * Get a corporation's whole library (AJAX)
     */
    public function getBlueprintsData($corporationId)
    {
        $corporationId = (int) $corporationId;

        try {
            // Verify user has access to this corporation
            $userCorpIds = $this->accessService->visibleCorporationIds();
            if ($userCorpIds !== null && !in_array($corporationId, $userCorpIds, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied to this corporation'
                ], 403);
            }

            return response()->json(['success' => true] + $this->stockService->page($corporationId, (int) auth()->id()));

        } catch (\Throwable $e) {
            Log::error('Blueprint Manager - Failed to load the library of corporation ' . $corporationId . ': ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => trans('blueprint-manager::common.library_failed')
            ], 500);
        }
    }
}

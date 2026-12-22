<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\Programme;
use BlueprintManager\Services\BlueprintAccessService;
use BlueprintManager\Services\BlueprintTreeService;
use BlueprintManager\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    use ActsForCorporations;

    public function __construct(
        private BlueprintAccessService $access,
        private StockService $stock,
        private BlueprintTreeService $tree
    ) {
    }

    public function index()
    {
        $corporationIds = $this->access->stockCorporationIds();
        $corporations = DB::table('corporation_infos')
            ->whereIn('corporation_id', DB::table('corporation_blueprints')->select('corporation_id'))
            ->when($corporationIds !== null, fn ($query) => $query->whereIn('corporation_id', $corporationIds))
            ->orderBy('name')
            ->get(['corporation_id', 'name']);

        return view('blueprint-manager::stock', [
            'corporations' => $corporations,
            'defaultCorporationId' => $this->access->defaultCorporationId($corporations->pluck('corporation_id')->all()),
        ]);
    }

    public function data(int $corporationId)
    {
        $this->allow('stock', $corporationId);
        $programme = Programme::ofCorporation($corporationId);

        return response()->json([
            'success' => true,
            'rows' => $this->stock->rows($corporationId, $programme),
            'branches' => $this->tree->tree()['branches'],
            'programme' => $programme !== null,
            'can_set' => $programme !== null && $this->canSet($corporationId),
        ]);
    }

    public function missing(int $corporationId)
    {
        $this->allow('stock', $corporationId);

        return response()->json([
            'success' => true,
            'rows' => $this->stock->missing($corporationId, Programme::ofCorporation($corporationId), $this->access->visibleCorporationIds()),
        ]);
    }

    /**
     * One blueprint's own minimum. Empty goes back to its class's.
     */
    public function minimum(Request $request, int $corporationId)
    {
        $programme = Programme::ofCorporation($corporationId);

        if (!$programme || !$this->canSet($corporationId)) {
            throw Refused::because('no_access', [], 403);
        }

        $asked = $request->validate(['type_id' => 'required|integer', 'minimum' => 'nullable|integer|min:0|max:100000']);
        $row = ['programme_id' => $programme->id, 'type_id' => (int) $asked['type_id']];

        isset($asked['minimum'])
            ? DB::table('blueprint_stock_thresholds')->updateOrInsert($row, ['minimum' => $asked['minimum'], 'updated_at' => now()])
            : DB::table('blueprint_stock_thresholds')->where($row)->delete();

        return $this->data($corporationId);
    }

    private function canSet(int $corporationId): bool
    {
        return BlueprintAccessService::covers($this->access->configurableCorporationIds(), $corporationId);
    }
}

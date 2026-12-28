<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\Destination;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\PriceClass;
use BlueprintManager\Models\Programme;
use BlueprintManager\Models\ProgrammeAccess;
use BlueprintManager\Services\BlueprintAccessService;
use BlueprintManager\Services\BlueprintTreeService;
use BlueprintManager\Services\DiscordMembers;
use BlueprintManager\Services\Locations;
use BlueprintManager\Services\PriceList;
use BlueprintManager\Services\ProgrammeMembers;
use BlueprintManager\Services\ShopStock;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Programmes and their prices. Every change answers with the whole programme,
 * so the page never shows something other than what was saved.
 */
class ProgrammeController extends Controller
{
    use ActsForCorporations;

    private const MOST_ISK = 'numeric|min:0|max:999999999999999';

    public function __construct(
        private BlueprintAccessService $access,
        private BlueprintTreeService $tree,
        private ProgrammeMembers $members
    ) {
    }

    public function index()
    {
        $corporationIds = $this->access->configurableCorporationIds();
        $programmes = Programme::with('corporation')
            ->when($corporationIds !== null, fn ($query) => $query->whereIn('corporation_id', $corporationIds))
            ->get()
            ->sortBy('corporation.name')
            ->values();

        $isAdmin = auth()->user()->can('blueprint-manager.settings');
        $without = !$isAdmin ? collect() : DB::table('corporation_infos')
            ->whereIn('corporation_id', DB::table('corporation_blueprints')->select('corporation_id'))
            ->whereNotIn('corporation_id', Programme::select('corporation_id'))
            ->orderBy('name')
            ->get(['corporation_id', 'name']);

        $branches = $this->branches();

        $list = $programmes->map(fn ($programme) => $programme->only(['id', 'enabled', 'charges']) + $this->overview($programme));

        return view('blueprint-manager::programmes', compact('list', 'without', 'branches', 'isAdmin'));
    }

    public function store(Request $request)
    {
        $this->adminOnly();
        $corporationId = (int) $request->validate(['corporation_id' => 'required|integer|exists:corporation_infos,corporation_id'])['corporation_id'];
        $programme = Programme::firstOrCreate(['corporation_id' => $corporationId]);

        return response()->json(['success' => true, 'id' => $programme->id]);
    }

    /**
     * A programme anyone ever asked something of is only stopped. Its requests
     * lean on it for prices, contracts and statistics, and it can start again.
     */
    public function destroy(Programme $programme)
    {
        $this->adminOnly();

        if ($this->requests($programme)->exists()) {
            $programme->update(['enabled' => false]);

            return $this->whole($programme);
        }

        DB::transaction(function () use ($programme) {
            foreach (['programme_access', 'price_classes', 'price_class_groups', 'price_overrides', 'level_multipliers', 'destinations', 'stock_thresholds', 'stock_state'] as $table) {
                DB::table('blueprint_' . $table)->where('programme_id', $programme->id)->delete();
            }
            Order::where('programme_id', $programme->id)->update(['programme_id' => null]);
            $programme->delete();
        });

        return response()->json(['success' => true, 'removed' => true]);
    }

    public function show(Programme $programme)
    {
        $this->allow('configurable', $programme->corporation_id);

        return $this->whole($programme);
    }

    public function update(Request $request, Programme $programme)
    {
        $this->allow('configurable', $programme->corporation_id);
        $asked = $request->validate([
            'enabled' => 'sometimes|boolean',
            'charges' => 'sometimes|boolean',
            'contract_issuer' => ['sometimes', Rule::in([Programme::ISSUER_CORPORATION, Programme::ISSUER_CHARACTER])],
            'issuer_character_id' => 'nullable|required_if:contract_issuer,character|integer',
            'order_scope' => ['sometimes', Rule::in([Programme::ORDER_NONE, Programme::ORDER_SHOWN, Programme::ORDER_ALL])],
            'hold_minutes' => 'sometimes|integer|min:5|max:1440',
            'price_step' => 'sometimes|integer|min:1|max:1000000000',
            'baseline_groups' => 'sometimes|nullable|array',
            'baseline_groups.*' => 'integer',
            'dm_events' => 'sometimes|nullable|array',
            'dm_events.*' => Rule::in(Programme::DM_EVENTS),
        ]);

        if (array_key_exists('baseline_groups', $asked)) {
            $asked['baseline_groups'] = array_map('intval', $asked['baseline_groups'] ?? []) ?: null;
        }

        if (array_key_exists('dm_events', $asked)) {
            $asked['dm_events'] = array_values(array_unique($asked['dm_events'] ?? [])) ?: null;
        }

        $programme->update($asked);

        return $this->whole($programme);
    }

    /**
     * What the public shop is called and what it sells.
     */
    public function shop(Request $request, Programme $programme)
    {
        $this->allow('configurable', $programme->corporation_id);
        $request->merge(['shop_slug' => strtolower(trim((string) $request->input('shop_slug'))) ?: null]);
        $asked = $request->validate([
            'shop_enabled' => 'required|boolean',
            'shop_slug' => ['nullable', 'required_if:shop_enabled,true', 'string', 'regex:/^[a-z0-9][a-z0-9-]{1,39}$/', Rule::unique('blueprint_programmes', 'shop_slug')->ignore($programme->id)],
            'shop_title' => 'nullable|string|max:120',
            'shop_text' => 'nullable|string|max:2000',
            'shop_shelves' => 'nullable|array',
            'shop_shelves.*' => 'string|max:255',
            'shop_groups' => 'nullable|array',
            'shop_groups.*' => 'integer|min:1',
        ], [
            'shop_slug.required_if' => trans('blueprint-manager::programmes.shop_needs_address'),
            'shop_slug.regex' => trans('blueprint-manager::programmes.shop_bad_address'),
            'shop_slug.unique' => trans('blueprint-manager::programmes.shop_taken'),
        ]);

        $programme->update(array_replace($asked, [
            'shop_title' => trim((string) ($asked['shop_title'] ?? '')) ?: null,
            'shop_text' => trim((string) ($asked['shop_text'] ?? '')) ?: null,
            'shop_shelves' => array_values(array_unique($asked['shop_shelves'] ?? [])) ?: null,
            'shop_groups' => array_values(array_unique(array_map('intval', $asked['shop_groups'] ?? []))) ?: null,
        ]));

        return $this->whole($programme);
    }

    public function levels(Request $request, Programme $programme)
    {
        $this->allow('configurable', $programme->corporation_id);
        $asked = $request->validate([
            'cheapest_percent' => 'required|numeric|min:0|max:100',
            'me' => 'array',
            'te' => 'array',
            'me.*' => 'required|numeric|min:0|max:1000',
            'te.*' => 'required|numeric|min:0|max:1000',
        ]);
        $cheapest = (float) $asked['cheapest_percent'];

        DB::transaction(function () use ($programme, $asked, $cheapest) {
            $programme->update(['cheapest_percent' => $cheapest]);
            DB::table('blueprint_level_multipliers')->where('programme_id', $programme->id)->delete();

            foreach (['me' => PriceList::TOP_ME, 'te' => PriceList::TOP_TE] as $kind => $top) {
                foreach ($asked[$kind] ?? [] as $level => $percent) {
                    // Only what was changed by hand is kept. The rest stays on
                    // the line and follows it.
                    if ($level > $top || abs($percent - PriceList::onLine($cheapest, (int) $level, $top)) < 0.005) {
                        continue;
                    }

                    DB::table('blueprint_level_multipliers')->insert([
                        'programme_id' => $programme->id,
                        'kind' => $kind,
                        'level' => (int) $level,
                        'percent' => $percent,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return $this->whole($programme);
    }

    public function saveClass(Request $request, Programme $programme, ?int $classId = null)
    {
        $this->allow('configurable', $programme->corporation_id);
        $asked = $request->validate([
            'name' => 'required|string|max:100',
            'per_copy' => 'required|' . self::MOST_ISK,
            'per_run' => 'required|' . self::MOST_ISK,
            'max_runs' => 'nullable|integer|min:1|max:1000000',
            'is_default' => 'boolean',
            'minimum' => 'nullable|integer|min:0|max:100000',
            'groups' => 'array',
            'groups.*' => 'integer',
        ]);

        DB::transaction(function () use ($programme, $classId, $asked) {
            $class = $classId === null
                ? new PriceClass(['programme_id' => $programme->id])
                : PriceClass::where('programme_id', $programme->id)->findOrFail($classId);
            $class->fill(array_intersect_key($asked, array_flip(['name', 'per_copy', 'per_run', 'max_runs', 'is_default'])))->save();

            if ($class->is_default) {
                PriceClass::where('programme_id', $programme->id)->where('id', '<>', $class->id)->update(['is_default' => false]);
            }

            $groups = array_values(array_unique(array_map('intval', $asked['groups'] ?? [])));
            // A branch belongs to one class: picking it here takes it from the other.
            DB::table('blueprint_price_class_groups')
                ->where('programme_id', $programme->id)
                ->where(fn ($query) => $query->where('class_id', $class->id)->orWhereIn('market_group_id', $groups))
                ->delete();
            DB::table('blueprint_price_class_groups')->insert(array_map(fn ($group) => [
                'programme_id' => $programme->id,
                'class_id' => $class->id,
                'market_group_id' => $group,
                'created_at' => now(),
                'updated_at' => now(),
            ], $groups));

            $this->setMinimum($programme, 'class_id', $class->id, $asked['minimum'] ?? null);
        });

        return $this->whole($programme);
    }

    public function deleteClass(Programme $programme, int $classId)
    {
        $this->allow('configurable', $programme->corporation_id);

        DB::transaction(function () use ($programme, $classId) {
            PriceClass::where('programme_id', $programme->id)->findOrFail($classId)->delete();
            DB::table('blueprint_price_class_groups')->where('class_id', $classId)->delete();
            $this->setMinimum($programme, 'class_id', $classId, null);
        });

        return $this->whole($programme);
    }

    public function savePrice(Request $request, Programme $programme)
    {
        $this->allow('configurable', $programme->corporation_id);
        $asked = $request->validate([
            'type_id' => 'required|integer|exists:invTypes,typeID',
            'per_copy' => 'required|' . self::MOST_ISK,
            'per_run' => 'required|' . self::MOST_ISK,
            'max_runs' => 'nullable|integer|min:1|max:1000000',
        ]);

        DB::table('blueprint_price_overrides')->updateOrInsert(
            ['programme_id' => $programme->id, 'type_id' => $asked['type_id']],
            ['per_copy' => $asked['per_copy'], 'per_run' => $asked['per_run'], 'max_runs' => $asked['max_runs'] ?? null, 'updated_at' => now()]
        );

        return $this->whole($programme);
    }

    public function deletePrice(Programme $programme, int $typeId)
    {
        $this->allow('configurable', $programme->corporation_id);
        DB::table('blueprint_price_overrides')->where('programme_id', $programme->id)->where('type_id', $typeId)->delete();

        return $this->whole($programme);
    }

    public function saveDestination(Request $request, Programme $programme, ?int $destinationId = null)
    {
        $this->allow('configurable', $programme->corporation_id);
        $asked = $request->validate([
            'kind' => ['sometimes', Rule::in([Destination::PICKUP, Destination::DELIVERY])],
            'name' => 'required_without:location_id|nullable|string|max:255',
            'fee' => 'nullable|' . self::MOST_ISK,
            'location_type' => ['nullable', 'required_with:location_id', Rule::in(Locations::TYPES)],
            'location_id' => 'nullable|required_with:location_type|integer|min:1',
        ]);
        $place = $destinationId === null
            ? new Destination(['programme_id' => $programme->id])
            : Destination::where('programme_id', $programme->id)->findOrFail($destinationId);
        $kind = $asked['kind'] ?? $place->kind;
        $found = isset($asked['location_id']) ? app(Locations::class)->name($asked['location_type'], (int) $asked['location_id']) : null;

        if (isset($asked['location_id']) && $found === null) {
            throw Refused::because('no_such_place');
        }

        $place->fill([
            'kind' => $kind,
            'name' => mb_substr($found ?? trim($asked['name']), 0, 255),
            // Picking up is free. What a place costs is the hauling.
            'fee' => $kind === Destination::PICKUP ? 0 : (float) ($asked['fee'] ?? 0),
            'location_type' => $found === null ? null : $asked['location_type'],
            'location_id' => $found === null ? null : (int) $asked['location_id'],
        ])->save();

        return $this->whole($programme);
    }

    public function deleteDestination(Programme $programme, int $destinationId)
    {
        $this->allow('configurable', $programme->corporation_id);
        Destination::where('programme_id', $programme->id)->where('id', $destinationId)->delete();

        return $this->whole($programme);
    }

    /**
     * Naming people is for whoever holds the settings permission, so a manager
     * can't hand their programme on.
     */
    public function name(Request $request, Programme $programme)
    {
        $this->adminOnly();
        $asked = $request->validate([
            'access' => ['required', Rule::in([ProgrammeAccess::MANAGER, ProgrammeAccess::VIEWER])],
            'subject_type' => ['required', Rule::in([ProgrammeAccess::USER, ProgrammeAccess::ROLE])],
            'subject_id' => 'required|integer',
        ]);

        if (!DB::table($asked['subject_type'] === ProgrammeAccess::ROLE ? 'roles' : 'users')->where('id', $asked['subject_id'])->exists()) {
            throw Refused::because('nobody');
        }

        ProgrammeAccess::firstOrCreate($asked + ['programme_id' => $programme->id]);

        return $this->whole($programme);
    }

    public function unname(Programme $programme, int $accessId)
    {
        $this->adminOnly();
        ProgrammeAccess::where('programme_id', $programme->id)->where('id', $accessId)->delete();

        return $this->whole($programme);
    }

    public function searchMembers(Request $request)
    {
        $this->adminOnly();

        return response()->json(['results' => array_map(
            fn ($found) => ['id' => $found['type'] . ':' . $found['id'], 'text' => $found['name'], 'type' => $found['type']],
            $this->members->search((string) $request->get('q'))
        )]);
    }

    /**
     * Characters SeAT holds a token for: nobody else's contracts reach it.
     */
    public function searchCharacters(Request $request)
    {
        $term = trim((string) $request->get('q'));

        return response()->json(['results' => mb_strlen($term) < 2 ? [] : DB::table('refresh_tokens')
            ->join('character_infos', 'character_infos.character_id', '=', 'refresh_tokens.character_id')
            ->whereNull('refresh_tokens.deleted_at')
            ->where('character_infos.name', 'like', '%' . addcslashes($term, '\\%_') . '%')
            ->orderBy('character_infos.name')
            ->limit(20)
            ->get(['character_infos.character_id as id', 'character_infos.name as text'])]);
    }

    public function searchLocations(Request $request, Locations $locations)
    {
        return response()->json(['results' => array_map(fn ($found) => [
            'id' => $found['type'] . ':' . $found['id'],
            'text' => $found['name'],
        ], $locations->search((string) $request->get('q')))]);
    }

    public function searchBlueprints(Request $request)
    {
        $term = trim((string) $request->get('q'));

        return response()->json(['results' => mb_strlen($term) < 2 ? [] : DB::table('invTypes')
            ->join('invGroups', 'invGroups.groupID', '=', 'invTypes.groupID')
            ->where('invGroups.categoryID', 9)
            ->where('invTypes.published', true)
            ->where('invTypes.typeName', 'like', '%' . addcslashes($term, '\\%_') . '%')
            ->orderBy('invTypes.typeName')
            ->limit(30)
            ->get(['invTypes.typeID as id', 'invTypes.typeName as text'])]);
    }

    private function requests(Programme $programme)
    {
        return Order::where('programme_id', $programme->id)->where('stage', '<>', Order::BASKET);
    }

    /** What the list of programmes says about one, beside its switches. */
    private function overview(Programme $programme): array
    {
        $named = collect($this->members->named($programme->id));

        return [
            'name' => $programme->corporation->name ?? '#' . $programme->corporation_id,
            'requests' => $this->requests($programme)->count(),
            'open' => $this->requests($programme)->whereIn('stage', Order::OPEN)->count(),
            'managers' => $named->where('access', ProgrammeAccess::MANAGER)->where('missing', false)->pluck('name')->values()->all(),
        ];
    }

    private function whole(Programme $programme)
    {
        $prices = PriceList::forProgramme($programme, $this->tree->tree());
        $groups = DB::table('blueprint_price_class_groups')->where('programme_id', $programme->id)->get()->groupBy('class_id');
        $minimums = DB::table('blueprint_stock_thresholds')->where('programme_id', $programme->id)->whereNotNull('class_id')->pluck('minimum', 'class_id');

        $levels = fn (string $kind, int $top, int $step) => array_map(fn ($level) => [
            'level' => $level,
            'percent' => $prices->percent($kind, $level),
        ], range(0, $top, $step));

        return response()->json([
            'success' => true,
            'programme' => $programme->only(['id', 'corporation_id', 'enabled', 'charges', 'contract_issuer', 'issuer_character_id', 'order_scope', 'hold_minutes', 'price_step', 'cheapest_percent', 'baseline_groups', 'dm_events']) + $this->overview($programme) + [
                'discord' => app(DiscordMembers::class)->state(),
                'issuer_name' => $programme->issuer_character_id
                    ? DB::table('character_infos')->where('character_id', $programme->issuer_character_id)->value('name')
                    : null,
                'classes' => $programme->classes()->get()->map(fn ($class) => $class->only(['id', 'name', 'per_copy', 'per_run', 'max_runs', 'is_default']) + [
                    'groups' => collect($groups->get($class->id))->pluck('market_group_id')->map(fn ($id) => (int) $id)->all(),
                    'minimum' => isset($minimums[$class->id]) ? (int) $minimums[$class->id] : null,
                ])->all(),
                'prices' => DB::table('blueprint_price_overrides')
                    ->leftJoin('invTypes', 'invTypes.typeID', '=', 'blueprint_price_overrides.type_id')
                    ->where('programme_id', $programme->id)
                    ->orderBy('invTypes.typeName')
                    ->get(['type_id', 'invTypes.typeName as name', 'per_copy', 'per_run', 'max_runs'])
                    ->map(fn ($row) => ['type_id' => (int) $row->type_id, 'name' => $row->name ?? '#' . $row->type_id, 'per_copy' => (float) $row->per_copy, 'per_run' => (float) $row->per_run, 'max_runs' => $row->max_runs])
                    ->all(),
                'me' => $levels('me', PriceList::TOP_ME, 1),
                'te' => $levels('te', PriceList::TOP_TE, 2),
                'destinations' => Destination::ofProgramme($programme->id)->get()->map->shown()->all(),
                'shop' => $this->shopOf($programme),
                'named' => $this->members->named($programme->id),
            ],
        ]);
    }

    private function shopOf(Programme $programme): array
    {
        $stock = app(ShopStock::class);
        $picked = $programme->shop_shelves ?? [];

        return [
            'enabled' => $programme->shop_enabled,
            'slug' => $programme->shop_slug,
            'suggested' => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) ($programme->corporation->ticker ?? ''))), '-'),
            'title' => $programme->shop_title,
            'text' => $programme->shop_text,
            'shelves' => $picked,
            'groups' => $programme->shop_groups ?? [],
            // One picked before and empty now stays pickable, or saving would drop it.
            'choices' => array_values(array_unique(array_merge($stock->shelves($programme->corporation_id), $picked))),
            'url' => $programme->shop_slug === null ? null : route('blueprint-manager.shop', ['slug' => $programme->shop_slug]),
        ] + $stock->count($programme);
    }

    private function setMinimum(Programme $programme, string $column, int $id, ?int $minimum): void
    {
        $row = ['programme_id' => $programme->id, $column => $id];

        $minimum
            ? DB::table('blueprint_stock_thresholds')->updateOrInsert($row, ['minimum' => $minimum, 'updated_at' => now()])
            : DB::table('blueprint_stock_thresholds')->where($row)->delete();
    }

    /**
     * Every branch by its full path, for the pickers.
     */
    private function branches(): array
    {
        $branches = $this->tree->tree()['branches'];
        $path = function (int $id) use (&$path, $branches): string {
            $parent = $branches[$id]['parent'];

            return ($parent !== null && isset($branches[$parent]) ? $path($parent) . ' > ' : '') . $branches[$id]['name'];
        };

        $paths = [];
        foreach (array_keys($branches) as $id) {
            $paths[$id] = $path($id);
        }
        asort($paths, SORT_NATURAL | SORT_FLAG_CASE);

        return $paths;
    }

    private function adminOnly(): void
    {
        if (!auth()->user()->can('blueprint-manager.settings')) {
            throw Refused::because('no_access', [], 403);
        }
    }
}

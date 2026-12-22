<?php

namespace BlueprintManager\Services;

use Illuminate\Support\Collection;
use Seat\Eveapi\Models\Assets\CorporationAsset;
use Seat\Eveapi\Models\Corporation\CorporationBlueprint;

class BlueprintService
{
    /**
     * Detect all blueprint containers for a corporation with station information
     * 
     * KEY INSIGHT: Blueprints ARE assets! The blueprint's item_id matches an asset's item_id.
     * The asset's location_id then points to the container.
     *
     * @param int $corporationId
     * @param array|null $hangarFilter Optional array of hangar divisions to scan (e.g., ['CorpSAG6', 'CorpSAG7'])
     * @return Collection Returns collection of objects with container_name and station_name
     */
    public function detectBlueprintContainers(int $corporationId, ?array $hangarFilter = null): Collection
    {
        // Type IDs for Upwell structures
        $upwellStructureTypes = [
            35825, // Raitaru
            35826, // Azbel
            35827, // Sotiyo
            35832, // Astrahus
            35833, // Fortizar
            35834, // Keepstar
            35835, // Athanor
            35836, // Tatara
        ];

        // Build blueprint query
        $blueprintQuery = CorporationBlueprint::where('corporation_id', $corporationId);

        // Apply hangar filter if provided
        if ($hangarFilter !== null && !empty($hangarFilter)) {
            $blueprintQuery->whereIn('location_flag', $hangarFilter);
        }

        // Get all blueprint item_ids (blueprints ARE assets!)
        $blueprintItemIds = $blueprintQuery->pluck('item_id')->unique();

        if ($blueprintItemIds->isEmpty()) {
            return collect();
        }

        // Find the asset records for these blueprints
        // The asset's location_id tells us which container they're in
        $blueprintAssets = CorporationAsset::where('corporation_id', $corporationId)
            ->whereIn('item_id', $blueprintItemIds)
            ->get();

        // Get unique container location_ids (where the blueprint assets are located)
        $containerIds = $blueprintAssets->pluck('location_id')->unique();

        // Get the container details
        $containers = CorporationAsset::where('corporation_id', $corporationId)
            ->whereIn('item_id', $containerIds)
            ->whereNotIn('type_id', $upwellStructureTypes)  // Exclude structures
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->get();

        // Get parent station information for each container
        $stationIds = $containers->pluck('location_id')->unique();
        $stations = CorporationAsset::where('corporation_id', $corporationId)
            ->whereIn('item_id', $stationIds)
            ->get()
            ->keyBy('item_id');

        $results = collect();

        foreach ($containers as $container) {
            $station = $stations->get($container->location_id);
            
            // Determine station name
            $stationName = 'Unknown Station';
            if ($station) {
                if (in_array($station->type_id, $upwellStructureTypes)) {
                    // Direct parent is a structure
                    $stationName = $station->name;
                } elseif ($station->type_id == 27) {
                    // Parent is an Office (type_id 27), look up the office's parent structure
                    $parentStation = CorporationAsset::where('corporation_id', $corporationId)
                        ->where('item_id', $station->location_id)
                        ->first();
                    if ($parentStation) {
                        $stationName = $parentStation->name ?? 'Unknown Station';
                    }
                }
            }

            $results->push((object) [
                'container_name' => $container->name,
                'station_name' => $stationName,
                'location_id' => $container->location_id,
            ]);
        }

        // Sort by station name, then by container name
        return $results->sortBy([
            ['station_name', 'asc'],
            ['container_name', 'asc'],
        ])->values();
    }
}

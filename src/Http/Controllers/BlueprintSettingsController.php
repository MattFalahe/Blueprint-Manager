<?php

namespace BlueprintManager\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use BlueprintManager\Models\BlueprintContainerConfig;
use BlueprintManager\Models\BlueprintDetectionSettings;
use BlueprintManager\Models\BlueprintLibraryVisibility;
use BlueprintManager\Services\BlueprintService;
use BlueprintManager\Services\DiscordRoleResolver;
use Illuminate\Validation\Rule;

class BlueprintSettingsController extends Controller
{
    protected $blueprintService;

    public function __construct(BlueprintService $blueprintService)
    {
        $this->blueprintService = $blueprintService;
    }

    /**
     * Display settings page
     */
    public function index()
    {
        // Get all available corporations
        $corporations = $this->getAvailableCorporations();
        
        // Get all container configurations
        $configurations = BlueprintContainerConfig::with('corporation')
            ->orderBy('corporation_id')
            ->orderBy('priority', 'desc')
            ->orderBy('display_category')
            ->get();

        return view('blueprint-manager::settings', compact('corporations', 'configurations'));
    }

    /**
     * Get all available corporations with blueprints
     */
    private function getAvailableCorporations()
    {
        // Get corporations that have blueprints
        $corporationsWithBlueprints = DB::table('corporation_blueprints')
            ->select('corporation_id')
            ->distinct()
            ->pluck('corporation_id');

        // Get corporation info for these corps
        $corporations = DB::table('corporation_infos')
            ->whereIn('corporation_id', $corporationsWithBlueprints)
            ->orderBy('name')
            ->get();

        return $corporations;
    }

    /**
     * Store a new container configuration
     */
    public function storeContainerConfig(Request $request)
    {
        try {
            $validated = $request->validate([
                'corporation_id' => 'required|integer',
                'container_name' => 'required|string|max:255',
                'match_type' => 'required|in:exact,contains,starts_with',
                'display_category' => 'required|string|max:100',
                'enabled' => 'boolean',
                'priority' => 'integer|min:0|max:100',
            ]);

            // Check for duplicates
            $exists = BlueprintContainerConfig::where('corporation_id', $validated['corporation_id'])
                ->where('container_name', $validated['container_name'])
                ->where('match_type', $validated['match_type'])
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'This configuration already exists'
                ], 422);
            }

            $config = BlueprintContainerConfig::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Configuration created successfully',
                'config' => $config->load('corporation')
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update an existing configuration
     */
    public function updateContainerConfig(Request $request, $id)
    {
        try {
            $config = BlueprintContainerConfig::findOrFail($id);

            $validated = $request->validate([
                'container_name' => 'sometimes|string|max:255',
                'match_type' => 'sometimes|in:exact,contains,starts_with',
                'display_category' => 'sometimes|string|max:100',
                'enabled' => 'boolean',
                'priority' => 'integer|min:0|max:100',
            ]);

            $config->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Configuration updated successfully',
                'config' => $config->load('corporation')
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a configuration
     */
    public function deleteContainerConfig($id)
    {
        try {
            $config = BlueprintContainerConfig::findOrFail($id);
            $config->delete();

            return response()->json([
                'success' => true,
                'message' => 'Configuration deleted successfully'
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle configuration enabled status
     */
    public function toggleEnabled($id)
    {
        try {
            $config = BlueprintContainerConfig::findOrFail($id);
            $config->enabled = !$config->enabled;
            $config->save();

            return response()->json([
                'success' => true,
                'enabled' => $config->enabled,
                'message' => $config->enabled ? 'Configuration enabled' : 'Configuration disabled'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Auto-detect blueprint containers for a corporation
     */
    public function detectContainers($corporationId)
    {
        try {
            // Get detection settings for hangar filter
            $settings = BlueprintDetectionSettings::find($corporationId);
            $hangarFilter = $settings ? $settings->getEnabledDivisions() : null;

            // Detect containers with hangar filter
            $containers = $this->blueprintService->detectBlueprintContainers($corporationId, $hangarFilter);

            // Get existing configurations for this corp
            $existingConfigs = BlueprintContainerConfig::where('corporation_id', $corporationId)
                ->pluck('container_name')
                ->toArray();

            // Filter out already configured containers
            $newContainers = $containers->reject(function ($container) use ($existingConfigs) {
                return in_array($container->container_name, $existingConfigs);
            });

            return response()->json([
                'success' => true,
                'containers' => $newContainers->values(),
                'total_found' => $containers->count(),
                'new_containers' => $newContainers->count(),
                'already_configured' => count($existingConfigs)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to detect containers: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get configurations for a specific corporation (AJAX)
     */
    public function getConfigsForCorporation($corporationId)
    {
        try {
            $configs = BlueprintContainerConfig::where('corporation_id', $corporationId)
                ->with('corporation')
                ->orderBy('priority', 'desc')
                ->orderBy('display_category')
                ->get();

            return response()->json([
                'success' => true,
                'configs' => $configs
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load configurations: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get detection settings for a corporation (AJAX)
     */
    public function getDetectionSettings($corporationId)
    {
        try {
            $picked = BlueprintDetectionSettings::pickedDivisions((int) $corporationId);
            $divisionNames = BlueprintDetectionSettings::getAvailableDivisionsWithNames($corporationId);

            return response()->json([
                'success' => true,
                'hangar_divisions' => $picked ?? [],
                'division_names' => $divisionNames
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load detection settings: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save detection settings for a corporation (AJAX)
     */
    public function saveDetectionSettings(Request $request, $corporationId)
    {
        try {
            $validated = $request->validate([
                'hangar_divisions' => 'nullable|array',
                'hangar_divisions.*' => 'string|in:CorpSAG1,CorpSAG2,CorpSAG3,CorpSAG4,CorpSAG5,CorpSAG6,CorpSAG7,AssetSafety'
            ]);

            $settings = BlueprintDetectionSettings::updateOrCreate(
                ['corporation_id' => $corporationId],
                // A form post leaves an empty list out, and ticking none is a valid choice.
                ['hangar_divisions' => $validated['hangar_divisions'] ?? []]
            );

            return response()->json([
                'success' => true,
                'message' => 'Hangar divisions saved successfully'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save detection settings: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available Discord roles for the webhook role-ping picker (AJAX).
     *
     * Unions every installed Discord role provider (SeAT Broadcast's
     * discord_roles, warlof seat_connector_sets, legacy warlof tables).
     * Returns available=false when none are installed, so the UI falls back
     * to plain manual ID entry.
     */
    public function getDiscordRoles()
    {
        try {
            return response()->json([
                'success'   => true,
                'available' => DiscordRoleResolver::isAvailable(),
                'label'     => DiscordRoleResolver::providerLabel(),
                'roles'     => DiscordRoleResolver::listRoles(),
            ]);
        } catch (\Exception $e) {
            // Never break the settings page over a role-provider hiccup —
            // degrade to manual entry.
            \Log::warning('Blueprint Manager - Error listing Discord roles: ' . $e->getMessage());

            return response()->json([
                'success'   => false,
                'available' => false,
                'label'     => 'Manual input only',
                'roles'     => [],
            ]);
        }
    }

    /**
     * Get webhook configurations
     */
    public function getWebhookConfigs()
    {
        $configs = \BlueprintManager\Models\WebhookConfig::with('corporation')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'configs' => $configs
        ]);
    }

    /**
     * Store new webhook configuration
     */
    public function storeWebhookConfig(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'webhook_url' => 'required|url',
                'corporation_id' => 'nullable|exists:corporation_infos,corporation_id',
                'notify_created' => 'required|boolean',
                'notify_approved' => 'required|boolean',
                'notify_rejected' => 'required|boolean',
                'notify_fulfilled' => 'required|boolean',
                'notify_ready' => 'required|boolean',
                'notify_contract_flagged' => 'required|boolean',
                'notify_stock_low' => 'required|boolean',
                'notify_stock_summary' => 'required|boolean',
                'notify_plugin_health' => 'required|boolean',
                'ping_role_created' => 'nullable|string|max:50',
                'ping_role_approved' => 'nullable|string|max:50',
                'ping_role_rejected' => 'nullable|string|max:50',
                'ping_role_fulfilled' => 'nullable|string|max:50',
                'ping_role_ready' => 'nullable|string|max:50',
                'ping_role_contract_flagged' => 'nullable|string|max:50',
                'ping_role_stock_low' => 'nullable|string|max:50',
                'ping_role_stock_summary' => 'nullable|string|max:50',
                'ping_role_plugin_health' => 'nullable|string|max:50',
                'requester_events' => 'nullable|array',
                'requester_events.*' => Rule::in(\BlueprintManager\Models\WebhookConfig::REQUESTER_EVENTS),
                'enabled' => 'required|boolean',
            ]);
    
            if (array_key_exists('requester_events', $validated)) {
                $validated['requester_events'] = array_values(array_unique($validated['requester_events'] ?? [])) ?: null;
            }

            // Remove empty role IDs
            foreach (preg_grep('/^ping_role_/', array_keys($validated)) as $field) {
                if (isset($validated[$field]) && empty(trim($validated[$field]))) {
                    $validated[$field] = null;
                }
            }
    
            $config = \BlueprintManager\Models\WebhookConfig::create($validated);
    
            return response()->json([
                'success' => true,
                'message' => 'Webhook configuration created successfully',
                'config' => $config->load('corporation')
            ]);
    
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create webhook configuration: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Update webhook configuration
     */
    public function updateWebhookConfig(Request $request, $id)
    {
        try {
            $config = \BlueprintManager\Models\WebhookConfig::findOrFail($id);
    
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'webhook_url' => 'required|url',
                'corporation_id' => 'nullable|exists:corporation_infos,corporation_id',
                'notify_created' => 'required|boolean',
                'notify_approved' => 'required|boolean',
                'notify_rejected' => 'required|boolean',
                'notify_fulfilled' => 'required|boolean',
                'notify_ready' => 'required|boolean',
                'notify_contract_flagged' => 'required|boolean',
                'notify_stock_low' => 'required|boolean',
                'notify_stock_summary' => 'required|boolean',
                'notify_plugin_health' => 'required|boolean',
                'ping_role_created' => 'nullable|string|max:50',
                'ping_role_approved' => 'nullable|string|max:50',
                'ping_role_rejected' => 'nullable|string|max:50',
                'ping_role_fulfilled' => 'nullable|string|max:50',
                'ping_role_ready' => 'nullable|string|max:50',
                'ping_role_contract_flagged' => 'nullable|string|max:50',
                'ping_role_stock_low' => 'nullable|string|max:50',
                'ping_role_stock_summary' => 'nullable|string|max:50',
                'ping_role_plugin_health' => 'nullable|string|max:50',
                'requester_events' => 'nullable|array',
                'requester_events.*' => Rule::in(\BlueprintManager\Models\WebhookConfig::REQUESTER_EVENTS),
                'enabled' => 'required|boolean',
            ]);
    
            if (array_key_exists('requester_events', $validated)) {
                $validated['requester_events'] = array_values(array_unique($validated['requester_events'] ?? [])) ?: null;
            }

            // Remove empty role IDs
            foreach (preg_grep('/^ping_role_/', array_keys($validated)) as $field) {
                if (isset($validated[$field]) && empty(trim($validated[$field]))) {
                    $validated[$field] = null;
                }
            }
    
            $config->update($validated);
    
            return response()->json([
                'success' => true,
                'message' => 'Webhook configuration updated successfully',
                'config' => $config->load('corporation')
            ]);
    
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update webhook configuration: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Delete webhook configuration
     */
    public function deleteWebhookConfig($id)
    {
        try {
            $config = \BlueprintManager\Models\WebhookConfig::findOrFail($id);
            $config->delete();

            return response()->json([
                'success' => true,
                'message' => 'Webhook configuration deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete webhook configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test webhook
     */
    public function testWebhook(Request $request)
    {
        try {
            $validated = $request->validate([
                'webhook_url' => 'required|url',
            ]);

            $response = \Illuminate\Support\Facades\Http::timeout(10)->post($validated['webhook_url'], [
                'username' => 'Blueprint Manager',
                'embeds' => [[
                    'title' => '🧪 Blueprint Manager Webhook Test',
                    'description' => 'This is a test notification from Blueprint Manager. If you see this, your webhook is configured correctly!',
                    'color' => 3447003,
                    'timestamp' => now()->toIso8601String(),
                    'footer' => [
                        'text' => 'Blueprint Manager'
                    ]
                ]]
            ]);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Test notification sent successfully!'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Webhook test failed: ' . $response->status() . ' - ' . $response->body()
                ], 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Webhook test failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get the library visibility setting for a corporation (AJAX).
     *
     * Falls back to the private default ('corp') when the corporation has no
     * row yet, so the UI always has something sensible to show.
     */
    public function getLibraryVisibility($corporationId)
    {
        try {
            $row = BlueprintLibraryVisibility::where('corporation_id', $corporationId)->first();

            return response()->json([
                'success' => true,
                'visibility_mode' => $row->visibility_mode ?? BlueprintLibraryVisibility::MODE_CORP,
                'shared_corporation_ids' => ($row && is_array($row->shared_corporation_ids))
                    ? array_values($row->shared_corporation_ids)
                    : [],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load library visibility: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save the library visibility setting for a corporation (AJAX).
     *
     * The allowlist is only persisted for the 'corporations' mode; every other
     * mode stores null so a later switch back to 'corp' leaves no stale list.
     */
    public function saveLibraryVisibility(Request $request, $corporationId)
    {
        try {
            $validated = $request->validate([
                'visibility_mode' => 'required|in:' . implode(',', BlueprintLibraryVisibility::MODES),
                'shared_corporation_ids' => 'nullable|array',
                'shared_corporation_ids.*' => 'integer',
            ]);

            $sharedIds = null;
            if ($validated['visibility_mode'] === BlueprintLibraryVisibility::MODE_CORPORATIONS) {
                $sharedIds = array_values(array_unique(array_map(
                    'intval',
                    $validated['shared_corporation_ids'] ?? []
                )));
            }

            BlueprintLibraryVisibility::updateOrCreate(
                ['corporation_id' => $corporationId],
                [
                    'visibility_mode' => $validated['visibility_mode'],
                    'shared_corporation_ids' => $sharedIds,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Library sharing settings saved successfully'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save library sharing settings: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * List every corporation known to SeAT for the sharing allowlist picker
     * (AJAX). These are the candidate corps a library can be shared *to*.
     */
    public function getShareableCorporations()
    {
        try {
            $corporations = DB::table('corporation_infos')
                ->select('corporation_id', 'name', 'ticker')
                ->orderBy('name')
                ->get();

            return response()->json([
                'success' => true,
                'corporations' => $corporations,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load corporations: ' . $e->getMessage()
            ], 500);
        }
    }
}


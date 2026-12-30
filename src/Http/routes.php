<?php
use Illuminate\Support\Facades\Route;

// The public shop, open to anyone with the address. Limited, since nobody has
// to sign in: a name is looked up with EVE, and an order's key can be guessed at.
Route::group([
    'namespace' => '\BlueprintManager\Http\Controllers',
    'middleware' => ['web', 'locale'],
    'prefix' => 'blueprints/{slug}',
], function () {
    Route::get('/', [
        'as' => 'blueprint-manager.shop',
        'uses' => 'ShopController@show',
        'middleware' => 'throttle:60,1,bp-shop',
    ]);

    Route::post('/name', [
        'as' => 'blueprint-manager.shop.name',
        'uses' => 'ShopController@name',
        'middleware' => ['throttle:20,1,bp-shop-name', 'throttle:200,60,bp-shop-names'],
    ]);

    Route::post('/order', [
        'as' => 'blueprint-manager.shop.send',
        'uses' => 'ShopController@send',
        'middleware' => ['throttle:6,1,bp-shop-send', 'throttle:30,60,bp-shop-hour'],
    ]);

    Route::get('/order/{key}', [
        'as' => 'blueprint-manager.shop.order',
        'uses' => 'ShopController@order',
        'middleware' => 'throttle:30,1,bp-shop-order',
    ])->where('key', '[Bb][Pp]-[A-Za-z0-9]{8}');
});

Route::group([
    'namespace' => '\BlueprintManager\Http\Controllers',
    'middleware' => ['web', 'auth', 'locale'],
    'prefix' => 'blueprint-manager',
], function () {
    
    // Blueprint Library Routes
    Route::get('/', [
        'as' => 'blueprint-manager.library',
        'uses' => 'BlueprintLibraryController@index',
        'middleware' => 'can:blueprint-manager.view',
    ]);
    
    Route::get('/library/data/{corporation_id}', [
        'as' => 'blueprint-manager.library.data',
        'uses' => 'BlueprintLibraryController@getBlueprintsData',
        'middleware' => 'can:blueprint-manager.view',
    ]);
    
    // The basket
    Route::get('/basket/{corporationId}', [
        'as' => 'blueprint-manager.basket',
        'uses' => 'BasketController@show',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    Route::post('/basket/{corporationId}/take', [
        'as' => 'blueprint-manager.basket.take',
        'uses' => 'BasketController@take',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    Route::post('/basket/{corporationId}/order', [
        'as' => 'blueprint-manager.basket.order',
        'uses' => 'BasketController@order',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    Route::get('/basket/{corporationId}/build/{typeId}', [
        'as' => 'blueprint-manager.basket.plan',
        'uses' => 'BasketController@plan',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    Route::post('/basket/{corporationId}/build', [
        'as' => 'blueprint-manager.basket.build',
        'uses' => 'BasketController@addAll',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    Route::put('/basket/{corporationId}/lines/{lineId}', [
        'as' => 'blueprint-manager.basket.update',
        'uses' => 'BasketController@update',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    Route::delete('/basket/{corporationId}', [
        'as' => 'blueprint-manager.basket.clear',
        'uses' => 'BasketController@clear',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    Route::post('/basket/{corporationId}/send', [
        'as' => 'blueprint-manager.basket.send',
        'uses' => 'BasketController@send',
        'middleware' => 'can:blueprint-manager.request',
    ]);

    // Requests. Whoever handles or watches a programme may hold no more than the
    // view permission, so the controller decides whose requests they get.
    Route::get('/requests', [
        'as' => 'blueprint-manager.requests',
        'uses' => 'BlueprintRequestController@index',
        'middleware' => 'can:blueprint-manager.view',
    ]);

    Route::get('/requests/data', [
        'as' => 'blueprint-manager.requests.data',
        'uses' => 'BlueprintRequestController@data',
        'middleware' => 'can:blueprint-manager.view',
    ]);

    Route::post('/orders/{order}/approve', [
        'as' => 'blueprint-manager.orders.approve',
        'uses' => 'BlueprintRequestController@approve',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/orders/{order}/reject', [
        'as' => 'blueprint-manager.orders.reject',
        'uses' => 'BlueprintRequestController@reject',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/orders/{order}/lines/{lineId}/reject', [
        'as' => 'blueprint-manager.orders.reject-line',
        'uses' => 'BlueprintRequestController@rejectLine',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/orders/{order}/ready', [
        'as' => 'blueprint-manager.orders.ready',
        'uses' => 'BlueprintRequestController@ready',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/orders/{order}/deliver', [
        'as' => 'blueprint-manager.orders.deliver',
        'uses' => 'BlueprintRequestController@deliver',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::get('/orders/{order}/lines/{lineId}/jobs', [
        'as' => 'blueprint-manager.orders.jobs',
        'uses' => 'BlueprintRequestController@jobs',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/orders/{order}/lines/{lineId}/jobs', [
        'as' => 'blueprint-manager.orders.link-job',
        'uses' => 'BlueprintRequestController@linkJob',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::delete('/orders/{order}/jobs/{jobId}', [
        'as' => 'blueprint-manager.orders.unlink-job',
        'uses' => 'BlueprintRequestController@unlinkJob',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/orders/{order}/cancel', [
        'as' => 'blueprint-manager.orders.cancel',
        'uses' => 'BlueprintRequestController@cancel',
        'middleware' => 'can:blueprint-manager.view',
    ]);

    // Requests from before 3.0
    Route::post('/requests/{blueprintRequest}/approve', [
        'as' => 'blueprint-manager.requests.approve',
        'uses' => 'BlueprintRequestController@approveSingle',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/requests/{blueprintRequest}/reject', [
        'as' => 'blueprint-manager.requests.reject',
        'uses' => 'BlueprintRequestController@rejectSingle',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::post('/requests/{blueprintRequest}/fulfill', [
        'as' => 'blueprint-manager.requests.fulfill',
        'uses' => 'BlueprintRequestController@fulfillSingle',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::delete('/requests/{blueprintRequest}', [
        'as' => 'blueprint-manager.requests.delete',
        'uses' => 'BlueprintRequestController@destroySingle',
        'middleware' => 'can:blueprint-manager.view',
    ]);

    // Programmes and prices
    Route::get('/programmes', [
        'as' => 'blueprint-manager.programmes',
        'uses' => 'ProgrammeController@index',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::post('/programmes', [
        'as' => 'blueprint-manager.programmes.store',
        'uses' => 'ProgrammeController@store',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::get('/programmes/search/members', [
        'as' => 'blueprint-manager.programmes.search.members',
        'uses' => 'ProgrammeController@searchMembers',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::get('/programmes/search/characters', [
        'as' => 'blueprint-manager.programmes.search.characters',
        'uses' => 'ProgrammeController@searchCharacters',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::get('/programmes/search/locations', [
        'as' => 'blueprint-manager.programmes.search.locations',
        'uses' => 'ProgrammeController@searchLocations',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::get('/programmes/search/blueprints', [
        'as' => 'blueprint-manager.programmes.search.blueprints',
        'uses' => 'ProgrammeController@searchBlueprints',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::get('/programmes/{programme}', [
        'as' => 'blueprint-manager.programmes.show',
        'uses' => 'ProgrammeController@show',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::put('/programmes/{programme}', [
        'as' => 'blueprint-manager.programmes.update',
        'uses' => 'ProgrammeController@update',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::delete('/programmes/{programme}', [
        'as' => 'blueprint-manager.programmes.delete',
        'uses' => 'ProgrammeController@destroy',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::put('/programmes/{programme}/shop', [
        'as' => 'blueprint-manager.programmes.shop',
        'uses' => 'ProgrammeController@shop',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::put('/programmes/{programme}/levels', [
        'as' => 'blueprint-manager.programmes.levels',
        'uses' => 'ProgrammeController@levels',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::post('/programmes/{programme}/classes', [
        'as' => 'blueprint-manager.programmes.classes.store',
        'uses' => 'ProgrammeController@saveClass',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::put('/programmes/{programme}/classes/{classId}', [
        'as' => 'blueprint-manager.programmes.classes.update',
        'uses' => 'ProgrammeController@saveClass',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::delete('/programmes/{programme}/classes/{classId}', [
        'as' => 'blueprint-manager.programmes.classes.delete',
        'uses' => 'ProgrammeController@deleteClass',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::post('/programmes/{programme}/prices', [
        'as' => 'blueprint-manager.programmes.prices.save',
        'uses' => 'ProgrammeController@savePrice',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::delete('/programmes/{programme}/prices/{typeId}', [
        'as' => 'blueprint-manager.programmes.prices.delete',
        'uses' => 'ProgrammeController@deletePrice',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::post('/programmes/{programme}/destinations', [
        'as' => 'blueprint-manager.programmes.destinations.store',
        'uses' => 'ProgrammeController@saveDestination',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::put('/programmes/{programme}/destinations/{destinationId}', [
        'as' => 'blueprint-manager.programmes.destinations.update',
        'uses' => 'ProgrammeController@saveDestination',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::delete('/programmes/{programme}/destinations/{destinationId}', [
        'as' => 'blueprint-manager.programmes.destinations.delete',
        'uses' => 'ProgrammeController@deleteDestination',
        'middleware' => 'can:blueprint-manager.programmes',
    ]);

    Route::post('/programmes/{programme}/members', [
        'as' => 'blueprint-manager.programmes.members.store',
        'uses' => 'ProgrammeController@name',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::delete('/programmes/{programme}/members/{accessId}', [
        'as' => 'blueprint-manager.programmes.members.delete',
        'uses' => 'ProgrammeController@unname',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    // Stock
    Route::get('/stock', [
        'as' => 'blueprint-manager.stock',
        'uses' => 'StockController@index',
        'middleware' => 'can:blueprint-manager.stock',
    ]);

    Route::get('/stock/{corporationId}/data', [
        'as' => 'blueprint-manager.stock.data',
        'uses' => 'StockController@data',
        'middleware' => 'can:blueprint-manager.stock',
    ]);

    Route::get('/stock/{corporationId}/missing', [
        'as' => 'blueprint-manager.stock.missing',
        'uses' => 'StockController@missing',
        'middleware' => 'can:blueprint-manager.stock',
    ]);

    Route::put('/stock/{corporationId}/minimum', [
        'as' => 'blueprint-manager.stock.minimum',
        'uses' => 'StockController@minimum',
        'middleware' => 'can:blueprint-manager.stock',
    ]);

    // Statistics Routes
    Route::get('/statistics', [
        'as' => 'blueprint-manager.statistics',
        'uses' => 'BlueprintStatisticsController@index',
        'middleware' => 'can:blueprint-manager.handle',
    ]);
    
    Route::get('/statistics/overall', [
        'as' => 'blueprint-manager.statistics.overall',
        'uses' => 'BlueprintStatisticsController@getOverallStats',
        'middleware' => 'can:blueprint-manager.handle',
    ]);
    
    Route::get('/statistics/delivery', [
        'as' => 'blueprint-manager.statistics.delivery',
        'uses' => 'BlueprintStatisticsController@getDeliveryStats',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    Route::get('/statistics/characters', [
        'as' => 'blueprint-manager.statistics.characters',
        'uses' => 'BlueprintStatisticsController@getCharacterStats',
        'middleware' => 'can:blueprint-manager.handle',
    ]);
    
    Route::get('/statistics/blueprints', [
        'as' => 'blueprint-manager.statistics.blueprints',
        'uses' => 'BlueprintStatisticsController@getBlueprintStats',
        'middleware' => 'can:blueprint-manager.handle',
    ]);
    
    Route::get('/statistics/character/{characterId}', [
        'as' => 'blueprint-manager.statistics.character-details',
        'uses' => 'BlueprintStatisticsController@getCharacterDetails',
        'middleware' => 'can:blueprint-manager.handle',
    ]);
    
    Route::get('/statistics/timeseries/{days?}', [
        'as' => 'blueprint-manager.statistics.timeseries',
        'uses' => 'BlueprintStatisticsController@getTimeSeriesStats',
        'middleware' => 'can:blueprint-manager.handle',
    ]);
    
    Route::get('/statistics/corporation/{corporationId}', [
        'as' => 'blueprint-manager.statistics.corporation',
        'uses' => 'BlueprintStatisticsController@getCorporationStats',
        'middleware' => 'can:blueprint-manager.handle',
    ]);

    // Settings Routes
    Route::get('/settings', [
        'as' => 'blueprint-manager.settings',
        'uses' => 'BlueprintSettingsController@index',
        'middleware' => 'can:blueprint-manager.settings',
    ]);
    
    Route::post('/settings/container-config', [
        'as' => 'blueprint-manager.settings.container.store',
        'uses' => 'BlueprintSettingsController@storeContainerConfig',
        'middleware' => 'can:blueprint-manager.settings',
    ]);
    
    Route::put('/settings/container-config/{config}', [
        'as' => 'blueprint-manager.settings.container.update',
        'uses' => 'BlueprintSettingsController@updateContainerConfig',
        'middleware' => 'can:blueprint-manager.settings',
    ]);
    
    Route::delete('/settings/container-config/{config}', [
        'as' => 'blueprint-manager.settings.container.delete',
        'uses' => 'BlueprintSettingsController@deleteContainerConfig',
        'middleware' => 'can:blueprint-manager.settings',
    ]);
    
    Route::get('/settings/detect-containers/{corporation_id}', [
        'as' => 'blueprint-manager.settings.detect',
        'uses' => 'BlueprintSettingsController@detectContainers',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    // Detection Settings Routes
    Route::get('/settings/detection-settings/{corporationId}', [
        'uses' => 'BlueprintSettingsController@getDetectionSettings',
        'as' => 'blueprint-manager.settings.detection-settings',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::post('/settings/detection-settings/{corporationId}', [
        'uses' => 'BlueprintSettingsController@saveDetectionSettings',
        'as' => 'blueprint-manager.settings.save-detection-settings',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    // Discord role picker (AJAX) — unions installed Discord role providers
    Route::get('/settings/discord-roles', [
        'as' => 'blueprint-manager.settings.discord-roles',
        'uses' => 'BlueprintSettingsController@getDiscordRoles',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    // Webhook Configuration Routes
    Route::get('/settings/webhooks', [
        'as' => 'blueprint-manager.settings.webhooks',
        'uses' => 'BlueprintSettingsController@getWebhookConfigs',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::post('/settings/webhooks', [
        'as' => 'blueprint-manager.settings.webhooks.store',
        'uses' => 'BlueprintSettingsController@storeWebhookConfig',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::put('/settings/webhooks/{id}', [
        'as' => 'blueprint-manager.settings.webhooks.update',
        'uses' => 'BlueprintSettingsController@updateWebhookConfig',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::delete('/settings/webhooks/{id}', [
        'as' => 'blueprint-manager.settings.webhooks.delete',
        'uses' => 'BlueprintSettingsController@deleteWebhookConfig',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::post('/settings/webhooks/test', [
        'as' => 'blueprint-manager.settings.webhooks.test',
        'uses' => 'BlueprintSettingsController@testWebhook',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    // Library Sharing (visibility) Routes
    Route::get('/settings/shareable-corporations', [
        'as' => 'blueprint-manager.settings.shareable-corporations',
        'uses' => 'BlueprintSettingsController@getShareableCorporations',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::get('/settings/library-visibility/{corporationId}', [
        'as' => 'blueprint-manager.settings.library-visibility',
        'uses' => 'BlueprintSettingsController@getLibraryVisibility',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    Route::post('/settings/library-visibility/{corporationId}', [
        'as' => 'blueprint-manager.settings.library-visibility.save',
        'uses' => 'BlueprintSettingsController@saveLibraryVisibility',
        'middleware' => 'can:blueprint-manager.settings',
    ]);

    // Help & Documentation Route
    Route::get('/help', [
        'as' => 'blueprint-manager.help',
        'uses' => 'BlueprintHelpController@index',
        'middleware' => 'can:blueprint-manager.view',
    ]);

    // SeAT admins only, as on Manager Core: the plugin's own admin permission
    // does not open it.
    Route::get('/diagnostic', [
        'as' => 'blueprint-manager.diagnostic',
        'uses' => 'BlueprintDiagnosticController@index',
        'middleware' => 'can:global.superuser',
    ]);
});

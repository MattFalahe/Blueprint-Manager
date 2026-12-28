<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;
use Seat\Eveapi\Models\Corporation\CorporationInfo;

class WebhookConfig extends Model
{
    /** Messages about a request that can also mention whoever made it. */
    public const REQUESTER_EVENTS = ['approved', 'rejected', 'ready', 'contract_flagged', 'fulfilled'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'blueprint_webhook_configs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'webhook_url',
        'corporation_id',
        'notify_created',
        'notify_approved',
        'notify_rejected',
        'notify_fulfilled',
        'ping_role_created',
        'ping_role_approved',
        'ping_role_rejected',
        'ping_role_fulfilled',
        'notify_ready',
        'notify_contract_flagged',
        'notify_stock_low',
        'notify_stock_summary',
        'ping_role_ready',
        'ping_role_contract_flagged',
        'ping_role_stock_low',
        'ping_role_stock_summary',
        'notify_plugin_health',
        'ping_role_plugin_health',
        'requester_events',
        'enabled',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'notify_created' => 'boolean',
        'notify_approved' => 'boolean',
        'notify_rejected' => 'boolean',
        'notify_fulfilled' => 'boolean',
        'notify_ready' => 'boolean',
        'notify_contract_flagged' => 'boolean',
        'notify_stock_low' => 'boolean',
        'notify_stock_summary' => 'boolean',
        'notify_plugin_health' => 'boolean',
        'health_sent_at' => 'datetime',
        'requester_events' => 'array',
        'enabled' => 'boolean',
    ];

    /**
     * Get the corporation associated with this webhook
     */
    public function corporation()
    {
        return $this->belongsTo(CorporationInfo::class, 'corporation_id', 'corporation_id');
    }
}

<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A private message to a requester, one per request and step.
 */
class DirectMessage extends Model
{
    public const PENDING = 'pending';
    public const SENT = 'sent';
    public const FAILED = 'failed';

    /** Discord will never deliver it, for a reason on the member's side. */
    public const REFUSED = 'refused';

    /** It no longer applied when its turn came. */
    public const SKIPPED = 'skipped';

    protected $table = 'blueprint_direct_messages';

    protected $guarded = ['id'];

    protected $casts = [
        'order_id' => 'integer',
        'user_id' => 'integer',
        'attempts' => 'integer',
        'sent_at' => 'datetime',
    ];
}

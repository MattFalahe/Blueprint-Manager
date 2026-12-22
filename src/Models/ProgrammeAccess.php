<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A SeAT account or role named on a programme.
 */
class ProgrammeAccess extends Model
{
    public const MANAGER = 'manager';
    public const VIEWER = 'viewer';

    public const USER = 'user';
    public const ROLE = 'role';

    protected $table = 'blueprint_programme_access';

    protected $fillable = ['programme_id', 'access', 'subject_type', 'subject_id'];

    protected $casts = ['programme_id' => 'integer', 'subject_id' => 'integer'];
}

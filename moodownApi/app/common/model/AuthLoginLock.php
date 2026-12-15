<?php

namespace app\common\model;

use support\Model;

/**
 * mo_auth_login_locks
 *
 * @property int|null $id
 * @property string|null $lock_key
 * @property int|null $fail_count
 * @property string|null $locked_until
 * @property string|null $last_failed_at
 * @property string|null $last_ip
 * @property string|null $last_user_agent
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class AuthLoginLock extends Model
{
    protected $table = 'auth_login_locks';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $guarded = [];

    protected $casts = [
        'locked_until' => 'datetime',
        'last_failed_at' => 'datetime',
    ];
}

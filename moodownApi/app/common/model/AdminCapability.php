<?php

namespace app\common\model;

use support\Model;

class AdminCapability extends Model
{
    protected $table = 'admin_capabilities';
    protected $guarded = [];

    public function roles()
    {
        return $this->belongsToMany(
            AdminRole::class,
            'admin_role_capabilities',
            'capability_id',
            'role_id'
        );
    }
}


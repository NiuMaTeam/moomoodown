<?php

namespace app\common\model;

use support\Model;

class AdminRole extends Model
{
    protected $table = 'admin_roles';
    protected $guarded = [];

    public function capabilities()
    {
        return $this->belongsToMany(
            AdminCapability::class,
            'admin_role_capabilities',
            'role_id',
            'capability_id'
        );
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'admin_user_roles', 'role_id', 'user_id');
    }
}


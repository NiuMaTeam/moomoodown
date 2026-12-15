<?php

namespace app\common\service;

use app\common\model\AdminCapability;
use app\common\model\AdminRole;

class AdminCapabilityService
{
    /** @return list<string> */
    public function roles(int $userId): array
    {
        return AdminRole::query()
            ->join('admin_user_roles as aur', 'aur.role_id', '=', 'admin_roles.id')
            ->where('aur.user_id', $userId)
            ->where('admin_roles.status', 1)
            ->orderBy('admin_roles.sort')
            ->pluck('admin_roles.code')
            ->map(fn ($code) => (string)$code)
            ->values()
            ->all();
    }

    /** @return list<string> */
    public function capabilities(int $userId): array
    {
        return AdminCapability::query()
            ->join('admin_role_capabilities as arc', 'arc.capability_id', '=', 'admin_capabilities.id')
            ->join('admin_user_roles as aur', 'aur.role_id', '=', 'arc.role_id')
            ->join('admin_roles as ar', 'ar.id', '=', 'aur.role_id')
            ->where('aur.user_id', $userId)
            ->where('ar.status', 1)
            ->where('admin_capabilities.status', 1)
            ->distinct()
            ->orderBy('admin_capabilities.sort')
            // MySQL 8 严格模式要求 DISTINCT 查询的排序字段也必须出现在 SELECT 中。
            ->get(['admin_capabilities.code', 'admin_capabilities.sort'])
            ->pluck('code')
            ->map(fn ($code) => (string)$code)
            ->values()
            ->all();
    }

    public function userCan(int $userId, string $capability): bool
    {
        $capability = trim($capability);
        if ($userId <= 0 || $capability === '') {
            return false;
        }

        return AdminCapability::query()
            ->join('admin_role_capabilities as arc', 'arc.capability_id', '=', 'admin_capabilities.id')
            ->join('admin_user_roles as aur', 'aur.role_id', '=', 'arc.role_id')
            ->join('admin_roles as ar', 'ar.id', '=', 'aur.role_id')
            ->where('aur.user_id', $userId)
            ->where('admin_capabilities.code', $capability)
            ->where('admin_capabilities.status', 1)
            ->where('ar.status', 1)
            ->exists();
    }
}

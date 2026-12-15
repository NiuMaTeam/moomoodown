<?php

namespace app\admin\auth\support;

use app\common\model\AdminUser;
use app\common\model\User;
use support\Request;

final class AdminAuth
{
    public static function id(?Request $request = null): ?int
    {
        $request = $request ?: request();
        $id = $request?->admin_id ?? null;
        return $id !== null ? (int)$id : null;
    }

    public static function user(?Request $request = null): ?AdminUser
    {
        $request = $request ?: request();
        $admin = $request?->admin ?? null;
        return $admin instanceof AdminUser ? $admin : null;
    }

    public static function check(?Request $request = null): bool
    {
        return self::id($request) !== null;
    }

    /** 统一用户 ID；迁移期间与旧 admin_id 并存。 */
    public static function userId(?Request $request = null): ?int
    {
        $request = $request ?: request();
        $id = $request?->admin_user_id ?? self::user($request)?->user_id;
        return $id !== null ? (int)$id : null;
    }


    public static function publicUser(?Request $request = null): ?User
    {
        $request = $request ?: request();
        $user = $request?->admin_user ?? null;
        return $user instanceof User ? $user : null;
    }
}

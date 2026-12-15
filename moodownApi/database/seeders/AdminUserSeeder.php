<?php

namespace database\seeders;

use app\common\model\AdminUser;

class AdminUserSeeder
{
    public const USERNAME = 'admin';
    public const PASSWORD = 'admin123';
    public const NICKNAME = '超级管理员';
    public const EMAIL = 'admin@moodown.local';

    public function run(): AdminUser
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $passwordHash = password_hash(self::PASSWORD, $algo);
        $now = date('Y-m-d H:i:s');

        /** @var AdminUser $admin */
        $admin = AdminUser::query()->withTrashed()->where('username', self::USERNAME)->first();

        if ($admin) {
            if ($admin->trashed()) {
                $admin->restore();
            }
            $admin->fill([
                'password_hash' => $passwordHash,
                'nickname' => self::NICKNAME,
                'email' => self::EMAIL,
                'status' => 1,
                'is_super' => 1,
                'password_changed_at' => $now,
            ])->save();

            return $admin->refresh();
        }

        return AdminUser::query()->create([
            'username' => self::USERNAME,
            'password_hash' => $passwordHash,
            'nickname' => self::NICKNAME,
            'email' => self::EMAIL,
            'mobile' => null,
            'status' => 1,
            'is_super' => 1,
            'password_changed_at' => $now,
        ]);
    }
}

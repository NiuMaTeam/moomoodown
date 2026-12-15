<?php

namespace app\admin\system\service;

use app\common\BasicService;
use app\common\model\AdminUser;

class AdminUserService extends BasicService
{
    protected ?string $modelClass = AdminUser::class;
}

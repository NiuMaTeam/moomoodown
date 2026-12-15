<?php

namespace app\admin\auth\middleware;

use app\admin\auth\support\AdminAuth;
use app\common\exception\ForbiddenException;
use app\common\service\AdminCapabilityService;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

class AdminCapabilityMiddleware implements MiddlewareInterface
{
    public function __construct(protected string $capability)
    {
    }

    public function process(Request $request, callable $handler): Response
    {
        if (strtoupper($request->method()) === 'OPTIONS') {
            return $handler($request);
        }

        $userId = AdminAuth::userId($request);
        if (!$userId || !(new AdminCapabilityService())->userCan($userId, $this->capability)) {
            throw new ForbiddenException('当前账号缺少权限：' . $this->capability, [
                'capability' => $this->capability,
            ]);
        }

        return $handler($request);
    }
}


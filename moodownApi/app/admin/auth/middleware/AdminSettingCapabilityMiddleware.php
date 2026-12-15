<?php

namespace app\admin\auth\middleware;

use app\admin\auth\support\AdminAuth;
use app\common\exception\ForbiddenException;
use app\common\service\AdminCapabilityService;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/** 根据配置分组实施细粒度权限，避免所有配置共用 setting.system。 */
class AdminSettingCapabilityMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        if (strtoupper($request->method()) === 'OPTIONS') return $handler($request);
        $path = '/' . ltrim((string)$request->path(), '/');
        $capability = 'setting.system';
        if (preg_match('#/settings/([^/]+)#', $path, $matches)) {
            $group = strtolower((string)$matches[1]);
            if (in_array($group, ['payment', 'payment_basic', 'withdraw'], true)) $capability = 'setting.payment';
            elseif ($group === 'comment') $capability = 'comment.settings';
            elseif (in_array($group, ['site', 'theme'], true)) $capability = 'setting.site';
        }
        $userId = AdminAuth::userId($request);
        if (!$userId || !(new AdminCapabilityService())->userCan($userId, $capability)) {
            throw new ForbiddenException('没有执行此操作的权限', 40301, ['capability' => $capability]);
        }
        return $handler($request);
    }
}

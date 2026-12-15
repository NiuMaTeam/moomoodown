<?php

namespace app\admin\auth\middleware;

use app\admin\auth\service\AuthService;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

class AdminAuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        if (strtoupper($request->method()) === 'OPTIONS') {
            return $handler($request);
        }

        $identity = (new AuthService())->authenticateIdentity($request);
        $request->admin_user_id = (int)$identity['user']->id;
        $request->admin_id = $identity['legacy_admin']?->id ? (int)$identity['legacy_admin']->id : null;
        $request->admin_user = $identity['user'];
        $request->admin = $identity['legacy_admin'];

        return $handler($request);
    }
}

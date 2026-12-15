<?php

namespace app\api\auth\middleware;

use app\api\auth\service\AuthService;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * 可选登录：有合法 token 则注入 user，否则继续匿名访问
 */
class ApiOptionalAuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        if (strtoupper($request->method()) === 'OPTIONS') {
            return $handler($request);
        }

        $user = (new AuthService())->tryAuthenticate($request);
        $request->user = $user;
        $request->user_id = $user?->id;

        return $handler($request);
    }
}

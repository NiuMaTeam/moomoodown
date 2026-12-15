<?php

namespace app\api\auth\middleware;

use app\api\auth\service\AuthService;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

class ApiAuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        if (strtoupper($request->method()) === 'OPTIONS') {
            return $handler($request);
        }

        $user = (new AuthService())->authenticate($request);
        $request->user_id = $user->id;
        $request->user = $user;

        return $handler($request);
    }
}

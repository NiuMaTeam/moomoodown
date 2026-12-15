<?php

namespace app\common\route;

interface RouteProviderInterface
{
    public static function registerRoutes(): void;
}

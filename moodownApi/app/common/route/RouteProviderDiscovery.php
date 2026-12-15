<?php

namespace app\common\route;

use RuntimeException;

final class RouteProviderDiscovery
{
    /** @var class-string<RouteProviderInterface>[]|null */
    private static ?array $providers = null;

    public static function providers(string $appPath): array
    {
        if (self::$providers !== null) {
            return self::$providers;
        }

        $files = glob(rtrim($appPath, '/\\') . '/*/route/RouteProvider.php') ?: [];
        sort($files, SORT_STRING);
        $providers = [];

        foreach ($files as $file) {
            $module = basename(dirname(dirname($file)));
            $class = "app\\{$module}\\route\\RouteProvider";
            if (!class_exists($class)) {
                throw new RuntimeException("Route provider class {$class} was not found in {$file}");
            }
            if (!is_subclass_of($class, RouteProviderInterface::class)) {
                throw new RuntimeException("Route provider {$class} must implement RouteProviderInterface");
            }
            $providers[] = $class;
        }

        return self::$providers = $providers;
    }

    public static function registerRoutes(string $appPath): void
    {
        foreach (self::providers($appPath) as $provider) {
            $provider::registerRoutes();
        }
    }
}

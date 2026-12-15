<?php

namespace app\common\process;

use LogicException;
use ReflectionClass;

/**
 * 扫描 app 各模块下 process 目录中的 PHP 文件，注册实现了 RegistersAsCustomProcess 的类。
 *
 * 约定：PSR-4 路径与命名空间一致（文件名与类名一致）。
 */
class ProcessDiscover
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function discover(): array
    {
        $pattern = base_path('app' . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . 'process' . DIRECTORY_SEPARATOR . '*.php');
        $files = glob($pattern) ?: [];
        $out = [];

        foreach ($files as $file) {
            $appRoot = realpath(base_path('app'));
            $full = realpath($file);
            if ($appRoot === false || $full === false || ! str_starts_with($full, $appRoot)) {
                continue;
            }

            $relative = substr($full, strlen($appRoot) + 1);
            $relative = str_replace('\\', '/', $relative);
            if (! str_ends_with($relative, '.php')) {
                continue;
            }
            // app/common/process 存放发现器和框架兼容进程，不属于业务自定义进程。
            if (str_starts_with($relative, 'common/process/')) {
                continue;
            }

            $class = 'app\\' . str_replace('/', '\\', substr($relative, 0, -4));
            if (! class_exists($class)) {
                continue;
            }

            $ref = new ReflectionClass($class);
            if ($ref->isAbstract() || ! $ref->implementsInterface(RegistersAsCustomProcess::class)) {
                continue;
            }

            /** @var class-string<RegistersAsCustomProcess> $class */
            $name = $class::processName();
            if ($name === 'webman' || $name === 'monitor') {
                throw new LogicException("Process name \"{$name}\" is reserved: {$class}");
            }
            if (isset($out[$name])) {
                throw new LogicException("Duplicate process name \"{$name}\": {$class}");
            }

            $out[$name] = array_merge(
                ['handler' => $class],
                $class::processConfig()
            );
        }

        return $out;
    }
}

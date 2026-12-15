<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

use support\Request;

return [
    // 生产环境务必保持 false：为 true 时接口会把异常堆栈和框架信息直接返回给客户端
    'debug' => (bool) env('APP_DEBUG', false),
    // PHP 8.4 + 部分第三方库（如 qiniu）会产生 E_DEPRECATED，开发启动时屏蔽
    'error_reporting' => E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED,
    'default_timezone' => 'Asia/Shanghai',
    'request_class' => Request::class,
    'public_path' => base_path() . DIRECTORY_SEPARATOR . 'public',
    'runtime_path' => base_path(false) . DIRECTORY_SEPARATOR . 'runtime',
    'controller_suffix' => 'Controller',
    'controller_reuse' => false,
];

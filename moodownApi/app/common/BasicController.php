<?php

namespace app\common;

use app\common\exception\ValidationException;
use app\common\support\JsonResponse;
use support\validation\Validator;
use Webman\Http\Request;
use Webman\Http\Response;

/**
 * 控制器基类：负责参数校验、统一响应，并自动注入同名 Logic。
 *
 * 约定（支持模块目录）：
 * app\admin\auth\controller\AuthController -> app\admin\auth\logic\AuthLogic
 * app\api\user\controller\UserController -> app\api\user\logic\UserLogic
 */
class BasicController
{
    protected mixed $logic = null;

    public function __construct()
    {
        $logicClass = str_replace(
            ['\\controller\\', 'Controller'],
            ['\\logic\\', 'Logic'],
            static::class
        );

        if (class_exists($logicClass)) {
            $this->logic = new $logicClass();
        }
    }

    /**
     * @throws ValidationException
     */
    protected function validate(Request $request, array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = Validator::make($request->all(), $rules, $messages, $attributes);
        if ($validator->fails()) {
            throw new ValidationException('参数验证失败', $validator->errors()->toArray());
        }

        return $validator->validated();
    }

    protected function success(mixed $data = null, string $message = 'success', int $status = 200): Response
    {
        return JsonResponse::success($data, $message, $status);
    }

    protected function fail(int $code = 50001, string $message = '系统内部错误', mixed $data = null, int $status = 200): Response
    {
        return JsonResponse::fail($code, $message, $data, $status);
    }

    protected function paginated(array $items, int $page = 1, int $pageSize = 20, int $total = 0, string $message = 'success'): Response
    {
        return JsonResponse::paginated($items, $page, $pageSize, $total, $message);
    }
}

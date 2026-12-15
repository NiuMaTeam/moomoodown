<?php

namespace app\common\exception;

use app\common\support\Response;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response as HttpResponse;
use support\exception\Handler as BaseHandler;

class Handler extends BaseHandler
{
    public function render(Request $request, Throwable $exception): HttpResponse
    {
        if ($exception instanceof BusinessException) {
            return Response::fail($exception->getCode() ?: 42201, $exception->getMessage(), $exception->data);
        }

        if ($exception instanceof \Illuminate\Database\QueryException) {
            $message = $exception->getMessage();
            if (str_contains($message, '1451') || str_contains($message, 'foreign key')) {
                return Response::fail(42240, '数据仍被其他记录引用，无法删除，请改为停用或先清理关联数据');
            }
        }

        if ($exception instanceof \support\validation\ValidationException) {
            return Response::fail(40001, $exception->getMessage() ?: '参数验证失败', method_exists($exception, 'errors') ? $exception->errors() : null);
        }

        if (config('app.debug')) {
            return parent::render($request, $exception);
        }

        return Response::fail(50001, $exception->getMessage() ?: '系统内部错误');
    }
}

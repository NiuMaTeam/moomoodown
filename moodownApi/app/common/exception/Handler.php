<?php

namespace app\common\exception;

use app\common\support\Response;
use support\exception\NotFoundException;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response as HttpResponse;
use support\exception\Handler as BaseHandler;

class Handler extends BaseHandler
{
    public function render(Request $request, Throwable $exception): HttpResponse
    {
        if ($exception instanceof NotFoundException) {
            return $this->notFound($request);
        }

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

        return Response::fail(50001, '服务暂时不可用，请稍后重试');
    }

    /**
     * 未匹配到的地址：接口返回 JSON，浏览器访问返回站点自己的 404 页面。
     * 目的之一是不把框架名称、版本等后端信息透出去。
     */
    protected function notFound(Request $request): HttpResponse
    {
        if ($request->expectsJson() || str_starts_with(ltrim($request->path(), '/'), 'api/')) {
            return json(['code' => 40401, 'message' => '接口不存在'])->withStatus(404);
        }

        $file = base_path('app/view/404.html');
        $html = is_file($file)
            ? file_get_contents($file)
            : '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>页面不存在</title></head><body><h1>404</h1><p>页面不存在</p></body></html>';

        return new HttpResponse(404, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}

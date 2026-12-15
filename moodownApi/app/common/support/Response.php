<?php

namespace app\common\support;

use Webman\Http\Response as HttpResponse;

final class Response
{
    public static function success(mixed $data = null, string $message = 'success', int $status = 200): HttpResponse
    {
        return json([
            'code' => 0,
            'message' => $message,
            'data' => $data,
            'request_id' => self::requestId(),
        ], $status);
    }

    public static function fail(int $code = 50001, string $message = '系统内部错误', mixed $data = null, int $status = 200): HttpResponse
    {
        return json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'request_id' => self::requestId(),
        ], $status);
    }

    public static function paginated(array $items, int $page = 1, int $pageSize = 20, int $total = 0, string $message = 'success'): HttpResponse
    {
        return self::success([
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $pageSize > 0 ? (int)ceil($total / $pageSize) : 0,
            ],
        ], $message);
    }

    protected static function requestId(): string
    {
        $request = request();
        if (!$request) {
            return '';
        }

        return (string)(
            $request->header('x-request-id')
            ?: $request->header('request-id')
            ?: ''
        );
    }
}

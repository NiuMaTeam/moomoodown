<?php

namespace app\common\support;

final class JsonResponse
{
    public static function success(mixed $data = null, string $message = 'success', int $status = 200): \Webman\Http\Response
    {
        return Response::success($data, $message, $status);
    }

    public static function fail(int $code = 50001, string $message = '系统内部错误', mixed $data = null, int $status = 200): \Webman\Http\Response
    {
        return Response::fail($code, $message, $data, $status);
    }

    public static function paginated(array $items, int $page = 1, int $pageSize = 20, int $total = 0, string $message = 'success'): \Webman\Http\Response
    {
        return Response::paginated($items, $page, $pageSize, $total, $message);
    }
}

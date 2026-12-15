<?php

namespace app\common\exception;

use RuntimeException;

class ApiException extends RuntimeException
{
    public mixed $data = null;

    public function __construct(
        string $message = '请求失败',
        int $code = 50001,
        mixed $data = null
    ) {
        $this->data = $data;
        parent::__construct($message, $code);
    }
}

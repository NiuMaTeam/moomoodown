<?php

namespace app\common\exception;

use RuntimeException;

class BusinessException extends RuntimeException
{
    public mixed $data = null;

    public function __construct(
        string $message = '业务错误',
        int $code = 42201,
        mixed $data = null
    ) {
        $this->data = $data;
        parent::__construct($message, $code);
    }
}

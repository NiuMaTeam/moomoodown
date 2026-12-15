<?php

namespace app\common\exception;

class ValidationException extends BusinessException
{
    public function __construct(string $message = '参数验证失败', mixed $data = null)
    {
        parent::__construct($message, 40001, $data);
    }
}

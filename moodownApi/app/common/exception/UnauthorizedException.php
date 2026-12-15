<?php

namespace app\common\exception;

class UnauthorizedException extends BusinessException
{
    public function __construct(string $message = '未登录或 Token 失效', mixed $data = null)
    {
        parent::__construct($message, 40101, $data);
    }
}

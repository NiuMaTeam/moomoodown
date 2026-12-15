<?php

namespace app\common\exception;

class ForbiddenException extends BusinessException
{
    public function __construct(string $message = '无访问权限', mixed $data = null)
    {
        parent::__construct($message, 40301, $data);
    }
}

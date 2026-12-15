<?php

namespace app\common\exception;

class NotFoundException extends BusinessException
{
    public function __construct(string $message = '数据不存在', mixed $data = null)
    {
        parent::__construct($message, 40401, $data);
    }
}

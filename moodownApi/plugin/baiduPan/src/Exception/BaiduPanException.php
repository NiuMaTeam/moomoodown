<?php

namespace plugin\baiduPan\Exception;

use RuntimeException;

class BaiduPanException extends RuntimeException
{
    public function __construct(
        string $message,
        protected int $errno = 0,
        protected mixed $payload = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $errno, $previous);
    }

    public function getErrno(): int
    {
        return $this->errno;
    }

    public function getPayload(): mixed
    {
        return $this->payload;
    }
}

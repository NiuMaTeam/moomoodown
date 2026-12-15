<?php

namespace app\common\service;

use support\Redis;
use Throwable;

/**
 * 基于 webman/redis（support\Redis）的限流与冷却锁。
 * Redis 异常时返回 null，由业务回退 DB。
 */
class RateLimitService
{
    protected string $prefix = 'moodown:rl:';

    protected function key(string $name): string
    {
        return $this->prefix . $name;
    }

    /**
     * 冷却锁：SET NX EX。成功返回 0；已存在返回剩余秒数；失败返回 null。
     */
    public function acquireCooldown(string $name, int $seconds): ?int
    {
        $key = $this->key($name);
        $seconds = max(1, $seconds);

        try {
            $ok = Redis::set($key, '1', 'EX', $seconds, 'NX');
            if ($ok) {
                return 0;
            }
            $ttl = (int)Redis::ttl($key);
            return $ttl > 0 ? $ttl : $seconds;
        } catch (Throwable) {
            return null;
        }
    }

    public function release(string $name): void
    {
        try {
            Redis::del($this->key($name));
        } catch (Throwable) {
        }
    }

    /**
     * 固定窗口计数 +1，返回当前次数；失败返回 null。
     */
    public function hit(string $name, int $windowSeconds): ?int
    {
        $key = $this->key($name);
        try {
            $count = (int)Redis::incr($key);
            if ($count === 1) {
                Redis::expire($key, max(1, $windowSeconds));
            }
            return $count;
        } catch (Throwable) {
            return null;
        }
    }

    public function get(string $name): ?int
    {
        try {
            $val = Redis::get($this->key($name));
            return $val === false || $val === null ? 0 : (int)$val;
        } catch (Throwable) {
            return null;
        }
    }

    public function ttl(string $name): ?int
    {
        try {
            $ttl = (int)Redis::ttl($this->key($name));
            return $ttl > 0 ? $ttl : 0;
        } catch (Throwable) {
            return null;
        }
    }

    public function setex(string $name, int $seconds, string $value = '1'): ?bool
    {
        try {
            return (bool)Redis::setex($this->key($name), max(1, $seconds), $value);
        } catch (Throwable) {
            return null;
        }
    }

    public function exists(string $name): ?bool
    {
        try {
            return (bool)Redis::exists($this->key($name));
        } catch (Throwable) {
            return null;
        }
    }

    public function del(string $name): void
    {
        $this->release($name);
    }

    public function secondsUntilEndOfDay(): int
    {
        $end = strtotime('tomorrow') ?: (time() + 86400);
        return max(1, $end - time());
    }
}

<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use app\common\model\AuthLoginLock;
use app\common\model\SecurityRiskLog;
use support\Request;

class AuthRiskService
{
    public const EVENT_HONEYPOT = 'honeypot';
    public const EVENT_EMAIL_SEND_LIMIT = 'email_send_limit';
    public const EVENT_IP_SEND_LIMIT = 'ip_send_limit';
    public const EVENT_PASSWORD_FAIL = 'password_fail';
    public const EVENT_PASSWORD_LOCK = 'password_lock';
    public const EVENT_CODE_FAIL = 'code_verify_fail';
    public const EVENT_CODE_ATTEMPTS = 'code_attempts_exceeded';

    public function __construct(
        protected ConfigService $configService = new ConfigService(),
        protected RateLimitService $rateLimit = new RateLimitService()
    ) {
    }

    public function passwordMaxFails(): int
    {
        return max(1, $this->configService->getInt('security.password_max_fails', 5));
    }

    public function passwordLockSeconds(): int
    {
        return max(60, $this->configService->getInt('security.password_lock_seconds', 900));
    }

    /** 第几次密码错误后开始要求图形验证码（默认第一次错误后就要） */
    public function captchaAfterFails(): int
    {
        return max(1, $this->configService->getInt('security.captcha_after_fails', 1));
    }

    /**
     * 当前锁定键已连续失败次数；Redis 不可用时读 DB 兜底。
     */
    public function failureCount(string $lockKey, bool $normalizeAccount = true): int
    {
        $key = $normalizeAccount ? $this->normalizeLockKey($lockKey) : $lockKey;
        $count = $this->rateLimit->get('auth:pwd:fail:' . $key);
        if ($count !== null) {
            return max(0, $count);
        }

        /** @var AuthLoginLock|null $lock */
        $lock = AuthLoginLock::query()->where('lock_key', $key)->first();

        return $lock ? max(0, (int)$lock->fail_count) : 0;
    }

    /** 是否需要人机验证（图形验证码） */
    public function requiresCaptcha(string $lockKey, bool $normalizeAccount = true): bool
    {
        return $this->failureCount($lockKey, $normalizeAccount) >= $this->captchaAfterFails();
    }

    public function honeypotField(): string
    {
        $field = $this->configService->getString('security.honeypot_field', 'website');
        return $field !== '' ? $field : 'website';
    }

    public function assertHoneypotEmpty(Request $request, ?string $email = null): void
    {
        $field = $this->honeypotField();
        $value = trim((string)$request->input($field, ''));
        if ($value === '') {
            return;
        }

        $this->log(
            self::EVENT_HONEYPOT,
            $email,
            $request->getRealIp(),
            (string)$request->header('user-agent', ''),
            '蜜罐字段被填写',
            ['field' => $field, 'value_length' => mb_strlen($value)]
        );

        throw new BusinessException('注册失败，请稍后重试', 42220);
    }

    /**
     * @param bool $normalizeAccount 为 true 时把账号归一化为 email:/username: 键
     */
    public function assertPasswordNotLocked(string $lockKey, Request $request, bool $normalizeAccount = true): void
    {
        $key = $normalizeAccount ? $this->normalizeLockKey($lockKey) : $lockKey;
        $redisLock = 'auth:pwd:lock:' . $key;

        $exists = $this->rateLimit->exists($redisLock);
        if ($exists === true) {
            $remain = (int)($this->rateLimit->ttl($redisLock) ?: $this->passwordLockSeconds());
            $this->throwPasswordLocked($key, $request, $remain);
        }

        if ($exists === false) {
            return;
        }

        // Redis 不可用：回退 DB
        /** @var AuthLoginLock|null $lock */
        $lock = AuthLoginLock::query()->where('lock_key', $key)->first();
        if (!$lock || !$lock->locked_until) {
            return;
        }

        $until = strtotime((string)$lock->locked_until);
        if ($until === false || $until <= time()) {
            return;
        }

        $this->throwPasswordLocked($key, $request, $until - time(), (string)$lock->locked_until);
    }

    /**
     * 记录密码失败；若本次触发冻结则抛出 BusinessException。
     */
    public function recordPasswordFailure(string $lockKey, Request $request, ?string $account = null): void
    {
        $key = $lockKey;
        $ip = $request->getRealIp();
        $ua = (string)$request->header('user-agent', '');
        $maxFails = $this->passwordMaxFails();
        $lockSeconds = $this->passwordLockSeconds();

        $failKey = 'auth:pwd:fail:' . $key;
        $lockRedisKey = 'auth:pwd:lock:' . $key;

        $count = $this->rateLimit->hit($failKey, $lockSeconds);
        if ($count !== null) {
            $locked = $count >= $maxFails;
            if ($locked) {
                $this->rateLimit->setex($lockRedisKey, $lockSeconds, '1');
                $this->rateLimit->del($failKey);
            }

            // 同步写一份 DB，便于后台查看
            $this->persistDbLock($key, $locked ? 0 : $count, $locked ? $lockSeconds : null, $ip, $ua);

            $this->log(
                $locked ? self::EVENT_PASSWORD_LOCK : self::EVENT_PASSWORD_FAIL,
                $account && str_contains($account, '@') ? strtolower($account) : null,
                $ip,
                $ua,
                $locked ? '密码连续错误触发冻结' : '密码错误',
                [
                    'lock_key' => $key,
                    'account' => $account,
                    'fail_count' => $locked ? $maxFails : $count,
                    'via' => 'redis',
                ]
            );

            if ($locked) {
                throw new BusinessException(
                    '登录失败次数过多，请 ' . max(1, (int)ceil($lockSeconds / 60)) . ' 分钟后再试',
                    40104,
                    [
                        'locked_until' => date('Y-m-d H:i:s', time() + $lockSeconds),
                        'remain_seconds' => $lockSeconds,
                    ]
                );
            }
            return;
        }

        // Redis 不可用：纯 DB
        $now = date('Y-m-d H:i:s');
        /** @var AuthLoginLock $lock */
        $lock = AuthLoginLock::query()->firstOrCreate(
            ['lock_key' => $key],
            [
                'fail_count' => 0,
                'locked_until' => null,
                'last_failed_at' => null,
                'last_ip' => '',
                'last_user_agent' => '',
            ]
        );

        if ($lock->locked_until && strtotime((string)$lock->locked_until) <= time()) {
            $lock->fail_count = 0;
            $lock->locked_until = null;
        }

        $lock->fail_count = (int)$lock->fail_count + 1;
        $lock->last_failed_at = $now;
        $lock->last_ip = $ip;
        $lock->last_user_agent = mb_substr($ua, 0, 1000);

        $locked = false;
        if ($lock->fail_count >= $maxFails) {
            $lock->locked_until = date('Y-m-d H:i:s', time() + $lockSeconds);
            $lock->fail_count = 0;
            $locked = true;
        }
        $lock->save();

        $this->log(
            $locked ? self::EVENT_PASSWORD_LOCK : self::EVENT_PASSWORD_FAIL,
            $account && str_contains($account, '@') ? strtolower($account) : null,
            $ip,
            $ua,
            $locked ? '密码连续错误触发冻结' : '密码错误',
            [
                'lock_key' => $key,
                'account' => $account,
                'fail_count' => $locked ? $maxFails : (int)$lock->fail_count,
                'locked_until' => $lock->locked_until ? (string)$lock->locked_until : null,
                'via' => 'db',
            ]
        );

        if ($locked) {
            throw new BusinessException(
                '登录失败次数过多，请 ' . max(1, (int)ceil($lockSeconds / 60)) . ' 分钟后再试',
                40104,
                [
                    'locked_until' => (string)$lock->locked_until,
                    'remain_seconds' => $lockSeconds,
                ]
            );
        }
    }

    public function clearPasswordFailures(string $lockKey): void
    {
        $this->rateLimit->del('auth:pwd:fail:' . $lockKey);
        $this->rateLimit->del('auth:pwd:lock:' . $lockKey);
        AuthLoginLock::query()->where('lock_key', $lockKey)->delete();
    }

    public function log(
        string $eventType,
        ?string $email,
        ?string $ip,
        ?string $userAgent,
        string $reason,
        array $meta = []
    ): void {
        try {
            SecurityRiskLog::query()->create([
                'event_type' => $eventType,
                'email' => $email ? strtolower(trim($email)) : '',
                'ip_address' => $ip,
                'user_agent' => mb_substr((string)$userAgent, 0, 1000),
                'reason' => mb_substr($reason, 0, 255),
                'meta' => $meta ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }

    protected function throwPasswordLocked(string $key, Request $request, int $remain, ?string $lockedUntil = null): void
    {
        $this->log(
            self::EVENT_PASSWORD_LOCK,
            null,
            $request->getRealIp(),
            (string)$request->header('user-agent', ''),
            '密码登录冻结中',
            ['lock_key' => $key, 'remain_seconds' => $remain]
        );

        throw new BusinessException(
            '登录失败次数过多，请 ' . max(1, (int)ceil($remain / 60)) . ' 分钟后再试',
            40104,
            [
                'locked_until' => $lockedUntil ?: date('Y-m-d H:i:s', time() + $remain),
                'remain_seconds' => $remain,
            ]
        );
    }

    protected function persistDbLock(string $key, int $failCount, ?int $lockSeconds, ?string $ip, string $ua): void
    {
        try {
            /** @var AuthLoginLock $lock */
            $lock = AuthLoginLock::query()->firstOrCreate(
                ['lock_key' => $key],
                [
                    'fail_count' => 0,
                    'locked_until' => null,
                    'last_failed_at' => null,
                    'last_ip' => '',
                    'last_user_agent' => '',
                ]
            );
            $lock->fail_count = $failCount;
            $lock->last_failed_at = date('Y-m-d H:i:s');
            $lock->last_ip = $ip;
            $lock->last_user_agent = mb_substr($ua, 0, 1000);
            $lock->locked_until = $lockSeconds
                ? date('Y-m-d H:i:s', time() + $lockSeconds)
                : null;
            $lock->save();
        } catch (\Throwable) {
        }
    }

    protected function normalizeLockKey(string $account): string
    {
        if (str_starts_with($account, 'user:') || str_starts_with($account, 'email:') || str_starts_with($account, 'username:')) {
            return $account;
        }

        $account = trim($account);
        if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
            return 'email:' . strtolower($account);
        }

        return 'username:' . strtolower($account);
    }
}

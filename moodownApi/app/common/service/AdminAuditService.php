<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use app\common\model\AdminLoginLog;
use app\common\model\AdminOperationLog;
use support\Log;
use support\Request;
use Throwable;

class AdminAuditService
{
    /** 账号连续失败上限（窗口内） */
    protected int $userFailMax = 8;

    /** 同一 IP 失败上限（窗口内，可覆盖多账号） */
    protected int $ipFailMax = 30;

    /** 失败计数 / 锁定窗口（秒） */
    protected int $failWindowSeconds = 900;

    /** 失败日志：窗口内前 N 条原样写入 */
    protected int $logDetailMax = 3;

    /** 失败日志：超出后每 N 次写一条聚合 */
    protected int $logAggregateEvery = 10;

    /** 失败日志聚合窗口（秒） */
    protected int $logWindowSeconds = 300;

    /** 第几次密码错误后要求图形验证码 */
    protected int $captchaAfterFails = 1;

    public function __construct(
        protected RateLimitService $rateLimit = new RateLimitService()
    ) {
    }

    /**
     * 登录前检查：账号或 IP 已被锁定则直接拒绝（避免继续吃 bcrypt）。
     */
    public function assertLoginAllowed(string $username, Request $request): void
    {
        $username = strtolower(trim($username));
        $ip = $request->getRealIp();

        $userTtl = $this->lockTtl($this->userLockKey($username));
        if ($userTtl > 0) {
            throw new BusinessException(
                '登录失败次数过多，请 ' . max(1, (int)ceil($userTtl / 60)) . ' 分钟后再试',
                40104,
                ['locked_until' => date('Y-m-d H:i:s', time() + $userTtl), 'remain_seconds' => $userTtl, 'scope' => 'user']
            );
        }

        $ipTtl = $this->lockTtl($this->ipLockKey($ip));
        if ($ipTtl > 0) {
            throw new BusinessException(
                '当前 IP 登录失败次数过多，请 ' . max(1, (int)ceil($ipTtl / 60)) . ' 分钟后再试',
                40104,
                ['locked_until' => date('Y-m-d H:i:s', time() + $ipTtl), 'remain_seconds' => $ipTtl, 'scope' => 'ip']
            );
        }
    }

    /**
     * 记录一次失败；若触发锁定返回 true。
     */
    public function recordLoginFailure(string $username, Request $request): bool
    {
        $username = strtolower(trim($username));
        $ip = $request->getRealIp();
        $window = $this->failWindowSeconds;
        $locked = false;

        $userCount = $this->rateLimit->hit($this->userFailKey($username), $window);
        if ($userCount !== null && $userCount >= $this->userFailMax) {
            $this->rateLimit->setex($this->userLockKey($username), $window, '1');
            $this->rateLimit->del($this->userFailKey($username));
            $locked = true;
        }

        $ipCount = $this->rateLimit->hit($this->ipFailKey($ip), $window);
        if ($ipCount !== null && $ipCount >= $this->ipFailMax) {
            $this->rateLimit->setex($this->ipLockKey($ip), $window, '1');
            $this->rateLimit->del($this->ipFailKey($ip));
            $locked = true;
        }

        // Redis 不可用时：用短冷却兜底，避免无限打库
        if ($userCount === null && $ipCount === null) {
            $cooldown = $this->rateLimit->acquireCooldown('admin:auth:fallback:' . md5($username . '|' . $ip), 2);
            // acquireCooldown 失败也无所谓，继续业务
            unset($cooldown);
        }

        return $locked;
    }

    public function clearLoginFailures(string $username, Request $request): void
    {
        $username = strtolower(trim($username));
        $this->rateLimit->del($this->userFailKey($username));
        $this->rateLimit->del($this->userLockKey($username));
        // IP 计数不整清：防止换号继续撞；成功登录只解除账号锁
    }

    /** 窗口内该账号已失败次数（Redis 不可用时返回 0，退化为仅靠锁定检查） */
    public function failureCount(string $username): int
    {
        $count = $this->rateLimit->get($this->userFailKey(strtolower(trim($username))));

        return $count === null ? 0 : max(0, $count);
    }

    /** 第一次密码错误后，后续尝试要求图形验证码 */
    public function requiresCaptcha(string $username): bool
    {
        return $this->failureCount($username) >= $this->captchaAfterFails;
    }

    /**
     * @param array<string, mixed>|null $requestData
     */
    public function writeLoginLog(
        ?int $adminId,
        string $username,
        string $loginType,
        bool $success,
        string $failureReason,
        Request $request,
        ?int $userId = null
    ): void {
        try {
            $ip = $request->getRealIp();
            if ($success) {
                $this->clearLogAggregate($username, $ip);
                $this->insertLoginLog($adminId, $userId, $username, $loginType, true, '', $request);
                return;
            }

            $decision = $this->decideFailureLogWrite($username, $ip, $failureReason);
            if (!$decision['write']) {
                return;
            }

            $reason = $failureReason;
            if (($decision['kind'] ?? '') === 'lock') {
                $reason = sprintf(
                    '登录尝试过多（已锁定约%d分钟，后续重复请求不再记明细）',
                    max(1, (int)ceil($this->failWindowSeconds / 60))
                );
            } elseif ($decision['total'] > $this->logDetailMax) {
                $reason = sprintf(
                    '%s（近%d分钟累计第%d次，已聚合重复日志）',
                    $failureReason,
                    max(1, (int)ceil($this->logWindowSeconds / 60)),
                    $decision['total']
                );
            }

            $this->insertLoginLog($adminId, $userId, $username, $loginType, false, $reason, $request);
        } catch (Throwable $e) {
            Log::error('admin.login_log.write_failed', [
                'message' => $e->getMessage(),
                'username' => $username,
            ]);
        }
    }

    /**
     * @return array{write:bool,total:int,kind?:string}
     */
    protected function decideFailureLogWrite(string $username, string $ip, string $failureReason): array
    {
        // 按「账号+IP」聚合，原因变化（密码错误→锁定）不重新开桶
        $aggKey = 'admin:login:log:agg:' . $this->pairBucket($username, $ip);

        // 已锁定后的重复请求：整个锁定期只落 1 条
        if ($failureReason === '登录尝试过多') {
            $noticeKey = 'admin:login:log:locknotice:' . $this->pairBucket($username, $ip);
            $acquired = $this->rateLimit->acquireCooldown($noticeKey, $this->failWindowSeconds);
            if ($acquired === 0) {
                $total = (int)($this->rateLimit->get($aggKey) ?: $this->userFailMax);
                return ['write' => true, 'total' => max($total, $this->userFailMax), 'kind' => 'lock'];
            }
            if ($acquired > 0) {
                return ['write' => false, 'total' => 0];
            }
            // Redis 不可用：近窗口已有「登录尝试过多」则跳过
            if ($this->hasRecentFailureReason($username, $ip, '登录尝试过多', $this->failWindowSeconds)) {
                return ['write' => false, 'total' => 0];
            }
            return ['write' => true, 'total' => $this->userFailMax, 'kind' => 'lock'];
        }

        $count = $this->rateLimit->hit($aggKey, $this->logWindowSeconds);
        if ($count === null) {
            $count = $this->countRecentFailureLogs($username, $ip, $this->logWindowSeconds) + 1;
        }

        if ($count <= $this->logDetailMax) {
            return ['write' => true, 'total' => $count];
        }

        if (($count - $this->logDetailMax) % $this->logAggregateEvery === 0) {
            return ['write' => true, 'total' => $count];
        }

        return ['write' => false, 'total' => $count];
    }

    protected function pairBucket(string $username, string $ip): string
    {
        return substr(hash('sha256', strtolower(trim($username)) . '|' . $ip), 0, 24);
    }

    protected function countRecentFailureLogs(string $username, string $ip, int $windowSeconds): int
    {
        try {
            return (int)AdminLoginLog::query()
                ->where('username', mb_substr($username, 0, 50))
                ->where('ip_address', $ip)
                ->where('status', 0)
                ->where('created_at', '>=', date('Y-m-d H:i:s', time() - $windowSeconds))
                ->count();
        } catch (Throwable) {
            return 0;
        }
    }

    protected function hasRecentFailureReason(string $username, string $ip, string $reasonPrefix, int $windowSeconds): bool
    {
        try {
            return AdminLoginLog::query()
                ->where('username', mb_substr($username, 0, 50))
                ->where('ip_address', $ip)
                ->where('status', 0)
                ->where('failure_reason', 'like', mb_substr($reasonPrefix, 0, 20) . '%')
                ->where('created_at', '>=', date('Y-m-d H:i:s', time() - $windowSeconds))
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    protected function clearLogAggregate(string $username, string $ip): void
    {
        $bucket = $this->pairBucket($username, $ip);
        $this->rateLimit->del('admin:login:log:agg:' . $bucket);
        $this->rateLimit->del('admin:login:log:locknotice:' . $bucket);
    }

    protected function insertLoginLog(
        ?int $adminId,
        ?int $userId,
        string $username,
        string $loginType,
        bool $success,
        string $failureReason,
        Request $request
    ): void {
        AdminLoginLog::query()->create([
            'admin_id' => $adminId,
            'user_id' => $userId,
            'username' => mb_substr($username, 0, 50),
            'login_type' => mb_substr($loginType, 0, 30),
            'status' => $success ? 1 : 0,
            'failure_reason' => $success ? '' : mb_substr($failureReason, 0, 255),
            'ip_address' => $request->getRealIp(),
            'user_agent' => mb_substr((string)$request->header('user-agent', ''), 0, 1000),
            'device' => mb_substr((string)($request->header('x-device-name') ?: ''), 0, 100),
            'browser' => '',
            'operating_system' => '',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param array<string, mixed>|null $requestData
     */
    public function writeOperationLog(
        ?int $adminId,
        string $module,
        string $action,
        string $description,
        string $targetType,
        string $targetId,
        string $method,
        string $path,
        ?array $requestData,
        int $responseCode,
        bool $success,
        string $errorMessage,
        Request $request
    ): void {
        try {
            AdminOperationLog::query()->create([
                'admin_id' => $adminId,
                'user_id' => isset($request->admin_user_id) ? (int)$request->admin_user_id : null,
                'module' => mb_substr($module, 0, 50),
                'action' => mb_substr($action, 0, 50),
                'description' => mb_substr($description, 0, 500),
                'target_type' => mb_substr($targetType, 0, 50),
                'target_id' => mb_substr($targetId, 0, 64),
                'request_method' => mb_substr(strtoupper($method), 0, 10),
                'request_path' => mb_substr($path, 0, 500),
                'request_data' => $requestData,
                'response_code' => $responseCode,
                'is_success' => $success ? 1 : 0,
                'error_message' => mb_substr($errorMessage, 0, 2000),
                'ip_address' => $request->getRealIp(),
                'user_agent' => mb_substr((string)$request->header('user-agent', ''), 0, 1000),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            Log::error('admin.operation_log.write_failed', [
                'message' => $e->getMessage(),
                'path' => $path,
            ]);
        }
    }

    /**
     * @param mixed $data
     * @return mixed
     */
    public function sanitizeRequestData(mixed $data): mixed
    {
        if (!is_array($data)) {
            return $data;
        }

        $sensitive = [
            'password', 'password_hash', 'old_password', 'new_password', 'confirm_password',
            'refresh_token', 'access_token', 'token', 'secret', 'jwt',
            'mail_password', 'smtp_password', 'secret_key', 'access_key',
        ];

        $out = [];
        foreach ($data as $key => $value) {
            $lower = strtolower((string)$key);
            if (in_array($lower, $sensitive, true) || str_contains($lower, 'password') || str_contains($lower, 'secret')) {
                $out[$key] = '***';
                continue;
            }
            $out[$key] = is_array($value) ? $this->sanitizeRequestData($value) : $value;
        }

        return $out;
    }

    public function loginFailureReason(string $error): string
    {
        return match ($error) {
            'user_not_found' => '用户不存在',
            'bad_password' => '密码错误',
            'disabled' => '账号已被禁用',
            'rate_limited' => '登录尝试过多',
            'captcha' => '图形验证码错误',
            default => $error !== '' ? $error : '登录失败',
        };
    }

    protected function lockTtl(string $lockKey): int
    {
        $exists = $this->rateLimit->exists($lockKey);
        if ($exists === true) {
            return max(1, (int)($this->rateLimit->ttl($lockKey) ?: $this->failWindowSeconds));
        }
        return 0;
    }

    protected function userFailKey(string $username): string
    {
        return 'admin:auth:fail:user:' . $username;
    }

    protected function ipFailKey(string $ip): string
    {
        return 'admin:auth:fail:ip:' . $ip;
    }

    protected function userLockKey(string $username): string
    {
        return 'admin:auth:lock:user:' . $username;
    }

    protected function ipLockKey(string $ip): string
    {
        return 'admin:auth:lock:ip:' . $ip;
    }
}

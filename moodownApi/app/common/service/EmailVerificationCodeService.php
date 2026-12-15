<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use app\common\model\EmailVerificationCode;
use support\Db;

class EmailVerificationCodeService
{
    public const PURPOSE_REGISTER = 'register';
    public const PURPOSE_LOGIN = 'login';
    public const PURPOSE_RESET_PASSWORD = 'reset_password';
    public const PURPOSE_BIND_EMAIL = 'bind_email';
    public const PURPOSE_CHANGE_EMAIL = 'change_email';

    public const STATUS_UNUSED = 0;
    public const STATUS_USED = 1;
    public const STATUS_INVALID = 2;

    public function __construct(
        protected ConfigService $configService = new ConfigService(),
        protected MailService $mailService = new MailService(),
        protected AuthRiskService $riskService = new AuthRiskService(),
        protected RateLimitService $rateLimit = new RateLimitService()
    ) {
    }

    /**
     * @return array{expires_in:int,resend_after:int}
     */
    public function sendCode(
        string $email,
        string $purpose,
        ?string $ip = null,
        ?int $userId = null,
        ?string $userAgent = null
    ): array {
        $email = strtolower(trim($email));
        $purpose = strtolower(trim($purpose));
        $ip = $ip !== null && $ip !== '' ? $ip : null;
        $userAgent = (string)$userAgent;
        $this->assertPurpose($purpose);

        $ttl = max(60, $this->configService->getInt('mail.code_ttl_seconds', 300));
        $resendInterval = max(10, $this->configService->getInt('mail.code_resend_interval_seconds', 60));
        $emailDailyLimit = max(1, $this->configService->getInt('mail.code_daily_limit', 10));
        $ipHourlyLimit = max(1, $this->configService->getInt('mail.code_ip_hourly_limit', 20));
        $ipDailyLimit = max(1, $this->configService->getInt('mail.code_ip_daily_limit', 50));
        $codeLength = max(4, min(8, $this->configService->getInt('mail.code_length', 6)));
        $maxAttempts = max(1, $this->configService->getInt('mail.code_max_attempts', 5));

        $cooldownKey = 'mail:cd:' . $email;
        $date = date('Ymd');
        $emailDayKey = "mail:email:day:{$email}:{$date}";
        $ipHourKey = $ip ? 'mail:ip:hour:' . $ip : null;
        $ipDayKey = $ip ? "mail:ip:day:{$ip}:{$date}" : null;

        $cooldownRemain = $this->rateLimit->acquireCooldown($cooldownKey, $resendInterval);
        if ($cooldownRemain === null) {
            $this->assertEmailResendIntervalDb($email, $resendInterval, $ip, $userAgent);
        } elseif ($cooldownRemain > 0) {
            $this->riskService->log(
                AuthRiskService::EVENT_EMAIL_SEND_LIMIT,
                $email,
                $ip,
                $userAgent,
                '同一邮箱发送过于频繁',
                ['resend_after' => $cooldownRemain, 'via' => 'redis']
            );
            throw new BusinessException(
                '发送过于频繁，请稍后再试',
                42212,
                ['resend_after' => $cooldownRemain]
            );
        }

        try {
            $this->assertCounterLimit(
                $emailDayKey,
                $emailDailyLimit,
                $this->rateLimit->secondsUntilEndOfDay(),
                fn () => $this->assertEmailDailyLimitDb($email, $emailDailyLimit, $ip, $userAgent),
                function (int $count) use ($email, $ip, $userAgent, $emailDailyLimit) {
                    $this->riskService->log(
                        AuthRiskService::EVENT_EMAIL_SEND_LIMIT,
                        $email,
                        $ip,
                        $userAgent,
                        '同一邮箱每日发送上限',
                        ['limit' => $emailDailyLimit, 'count' => $count, 'via' => 'redis']
                    );
                    throw new BusinessException('今日验证码发送次数已达上限', 42213);
                }
            );

            if ($ipHourKey && $ipDayKey) {
                $this->assertCounterLimit(
                    $ipHourKey,
                    $ipHourlyLimit,
                    3600,
                    fn () => $this->assertIpHourlyLimitDb($ip, $ipHourlyLimit, $email, $userAgent),
                    function (int $count) use ($email, $ip, $userAgent, $ipHourlyLimit) {
                        $this->riskService->log(
                            AuthRiskService::EVENT_IP_SEND_LIMIT,
                            $email,
                            $ip,
                            $userAgent,
                            '同一 IP 每小时发送上限',
                            ['limit' => $ipHourlyLimit, 'count' => $count, 'via' => 'redis']
                        );
                        throw new BusinessException('当前网络发送过于频繁，请稍后再试', 42221);
                    }
                );

                $this->assertCounterLimit(
                    $ipDayKey,
                    $ipDailyLimit,
                    $this->rateLimit->secondsUntilEndOfDay(),
                    fn () => $this->assertIpDailyLimitDb($ip, $ipDailyLimit, $email, $userAgent),
                    function (int $count) use ($email, $ip, $userAgent, $ipDailyLimit) {
                        $this->riskService->log(
                            AuthRiskService::EVENT_IP_SEND_LIMIT,
                            $email,
                            $ip,
                            $userAgent,
                            '同一 IP 每日发送上限',
                            ['limit' => $ipDailyLimit, 'count' => $count, 'via' => 'redis']
                        );
                        throw new BusinessException('当前网络今日发送次数已达上限', 42222);
                    }
                );
            }

            $code = $this->generateCode($codeLength);
            $now = date('Y-m-d H:i:s');
            $expiresAt = date('Y-m-d H:i:s', time() + $ttl);

            Db::connection()->beginTransaction();
            try {
                EmailVerificationCode::query()
                    ->where('email', $email)
                    ->where('purpose', $purpose)
                    ->where('status', self::STATUS_UNUSED)
                    ->update(['status' => self::STATUS_INVALID]);

                EmailVerificationCode::query()->create([
                    'user_id' => $userId,
                    'email' => $email,
                    'purpose' => $purpose,
                    'code_hash' => password_hash($code, PASSWORD_BCRYPT),
                    'status' => self::STATUS_UNUSED,
                    'attempt_count' => 0,
                    'max_attempts' => $maxAttempts,
                    'request_ip' => $ip,
                    'expires_at' => $expiresAt,
                    'used_at' => null,
                    'created_at' => $now,
                ]);

                $subject = $this->configService->getString('mail.subject_verification', '【MOODOWN】邮箱验证码');
                $fromName = $this->configService->getString('mail.from_name') ?: (string)config('mail.from_name', 'MOODOWN');
                $ttlMinutes = max(1, (int)ceil($ttl / 60));
                $purposeLabels = [
                    self::PURPOSE_REGISTER => '注册账号',
                    self::PURPOSE_LOGIN => '登录账号',
                    self::PURPOSE_RESET_PASSWORD => '重置密码',
                    self::PURPOSE_BIND_EMAIL => '绑定邮箱',
                    self::PURPOSE_CHANGE_EMAIL => '更换邮箱',
                ];

                $vars = [
                    'code' => $code,
                    'ttl_minutes' => $ttlMinutes,
                    'email' => $email,
                    'purpose' => $purpose,
                    'purpose_label' => $purposeLabels[$purpose] ?? '身份验证',
                    'site_name' => $fromName,
                ];

                $subject = strtr($subject, [
                    '{code}' => $code,
                    '{ttl_minutes}' => (string)$ttlMinutes,
                    '{email}' => $email,
                    '{purpose}' => $purpose,
                    '{site_name}' => $fromName,
                ]);

                $body = $this->mailService->renderTemplate('verification', $vars);

                $this->mailService->send($email, $subject, $body, [
                    'user_id' => $userId,
                    'mail_type' => 'verification',
                    'content_summary' => '发送邮箱验证码（不记录明文）',
                    'is_html' => true,
                ]);

                Db::connection()->commit();
            } catch (\Throwable $e) {
                Db::connection()->rollBack();
                throw $e;
            }

            // 发送成功后再累加 Redis 计数（冷却锁已在前面 SET）
            $this->rateLimit->hit($emailDayKey, $this->rateLimit->secondsUntilEndOfDay());
            if ($ipHourKey && $ipDayKey) {
                $this->rateLimit->hit($ipHourKey, 3600);
                $this->rateLimit->hit($ipDayKey, $this->rateLimit->secondsUntilEndOfDay());
            }
        } catch (\Throwable $e) {
            // 发送失败释放冷却，允许立即重试
            if ($cooldownRemain === 0) {
                $this->rateLimit->release($cooldownKey);
            }
            throw $e;
        }

        return [
            'expires_in' => $ttl,
            'resend_after' => $resendInterval,
        ];
    }

    public function verifyCode(string $email, string $purpose, string $code, ?string $ip = null, ?string $userAgent = null): bool
    {
        $email = strtolower(trim($email));
        $purpose = strtolower(trim($purpose));
        $code = trim($code);
        $this->assertPurpose($purpose);

        /** @var EmailVerificationCode|null $record */
        $record = EmailVerificationCode::query()
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->where('status', self::STATUS_UNUSED)
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            $this->riskService->log(
                AuthRiskService::EVENT_CODE_FAIL,
                $email,
                $ip,
                $userAgent,
                '验证码无效或已过期'
            );
            throw new BusinessException('验证码无效或已过期', 42214);
        }

        if ($record->expires_at && strtotime((string)$record->expires_at) < time()) {
            $record->status = self::STATUS_INVALID;
            $record->save();
            $this->riskService->log(
                AuthRiskService::EVENT_CODE_FAIL,
                $email,
                $ip,
                $userAgent,
                '验证码已过期'
            );
            throw new BusinessException('验证码已过期', 42215);
        }

        if ((int)$record->attempt_count >= (int)$record->max_attempts) {
            $record->status = self::STATUS_INVALID;
            $record->save();
            $this->riskService->log(
                AuthRiskService::EVENT_CODE_ATTEMPTS,
                $email,
                $ip,
                $userAgent,
                '验证码尝试次数过多'
            );
            throw new BusinessException('验证码尝试次数过多', 42216);
        }

        if (!password_verify($code, (string)$record->code_hash)) {
            $record->attempt_count = (int)$record->attempt_count + 1;
            $exceeded = $record->attempt_count >= (int)$record->max_attempts;
            if ($exceeded) {
                $record->status = self::STATUS_INVALID;
            }
            $record->save();

            $this->riskService->log(
                $exceeded ? AuthRiskService::EVENT_CODE_ATTEMPTS : AuthRiskService::EVENT_CODE_FAIL,
                $email,
                $ip,
                $userAgent,
                $exceeded ? '验证码错误次数达上限' : '验证码错误',
                ['attempt_count' => (int)$record->attempt_count, 'max_attempts' => (int)$record->max_attempts]
            );

            throw new BusinessException(
                $exceeded ? '验证码尝试次数过多' : '验证码错误',
                $exceeded ? 42216 : 42217
            );
        }

        $record->status = self::STATUS_USED;
        $record->used_at = date('Y-m-d H:i:s');
        $record->save();

        return true;
    }

    /**
     * Redis 预检计数；不可用时走 DB 回调。
     * 注意：真正 +1 在发送成功后 hit，这里只 peek。
     *
     * @param callable():void $dbFallback
     * @param callable(int):void $onExceeded
     */
    protected function assertCounterLimit(
        string $key,
        int $limit,
        int $windowSeconds,
        callable $dbFallback,
        callable $onExceeded
    ): void {
        $count = $this->rateLimit->get($key);
        if ($count === null) {
            $dbFallback();
            return;
        }
        if ($count >= $limit) {
            $onExceeded($count);
        }
        // $windowSeconds 预留给后续滑动窗口扩展
        unset($windowSeconds);
    }

    protected function assertEmailResendIntervalDb(string $email, int $resendInterval, ?string $ip, string $userAgent): void
    {
        $latest = EmailVerificationCode::query()
            ->where('email', $email)
            ->orderByDesc('id')
            ->first();

        if (!$latest || !$latest->created_at) {
            return;
        }

        $elapsed = time() - strtotime((string)$latest->created_at);
        if ($elapsed >= $resendInterval) {
            return;
        }

        $remain = $resendInterval - $elapsed;
        $this->riskService->log(
            AuthRiskService::EVENT_EMAIL_SEND_LIMIT,
            $email,
            $ip,
            $userAgent,
            '同一邮箱发送过于频繁',
            ['resend_after' => $remain, 'via' => 'db']
        );

        throw new BusinessException(
            '发送过于频繁，请稍后再试',
            42212,
            ['resend_after' => $remain]
        );
    }

    protected function assertEmailDailyLimitDb(string $email, int $dailyLimit, ?string $ip, string $userAgent): void
    {
        $todayCount = EmailVerificationCode::query()
            ->where('email', $email)
            ->where('created_at', '>=', date('Y-m-d 00:00:00'))
            ->count();

        if ($todayCount < $dailyLimit) {
            return;
        }

        $this->riskService->log(
            AuthRiskService::EVENT_EMAIL_SEND_LIMIT,
            $email,
            $ip,
            $userAgent,
            '同一邮箱每日发送上限',
            ['limit' => $dailyLimit, 'count' => $todayCount, 'via' => 'db']
        );

        throw new BusinessException('今日验证码发送次数已达上限', 42213);
    }

    protected function assertIpHourlyLimitDb(string $ip, int $limit, string $email, string $userAgent): void
    {
        $count = EmailVerificationCode::query()
            ->where('request_ip', $ip)
            ->where('created_at', '>=', date('Y-m-d H:i:s', time() - 3600))
            ->count();

        if ($count < $limit) {
            return;
        }

        $this->riskService->log(
            AuthRiskService::EVENT_IP_SEND_LIMIT,
            $email,
            $ip,
            $userAgent,
            '同一 IP 每小时发送上限',
            ['limit' => $limit, 'count' => $count, 'via' => 'db']
        );

        throw new BusinessException('当前网络发送过于频繁，请稍后再试', 42221);
    }

    protected function assertIpDailyLimitDb(string $ip, int $limit, string $email, string $userAgent): void
    {
        $count = EmailVerificationCode::query()
            ->where('request_ip', $ip)
            ->where('created_at', '>=', date('Y-m-d 00:00:00'))
            ->count();

        if ($count < $limit) {
            return;
        }

        $this->riskService->log(
            AuthRiskService::EVENT_IP_SEND_LIMIT,
            $email,
            $ip,
            $userAgent,
            '同一 IP 每日发送上限',
            ['limit' => $limit, 'count' => $count, 'via' => 'db']
        );

        throw new BusinessException('当前网络今日发送次数已达上限', 42222);
    }

    protected function assertPurpose(string $purpose): void
    {
        $allowed = [
            self::PURPOSE_REGISTER,
            self::PURPOSE_LOGIN,
            self::PURPOSE_RESET_PASSWORD,
            self::PURPOSE_BIND_EMAIL,
            self::PURPOSE_CHANGE_EMAIL,
        ];
        if (!in_array($purpose, $allowed, true)) {
            throw new BusinessException('不支持的验证码用途', 42218);
        }
    }

    protected function generateCode(int $length): string
    {
        $max = (10 ** $length) - 1;
        return str_pad((string)random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }
}
